<?php
// PHP 5.2.17 compatibility. No short tags, namespaces, closures or modern PHP includes.
if (!defined('ACRORED_VISIT_ENTRY')) exit;
ini_set('display_errors', '0');
if (version_compare(PHP_VERSION, '5.4', '<')) ini_set('magic_quotes_runtime', '0');
umask(0077);

function legacyStatus($code)
{
    $messages = array(400=>'Bad Request',401=>'Unauthorized',403=>'Forbidden',
        405=>'Method Not Allowed',503=>'Service Unavailable');
    header('HTTP/1.1 '.$code.' '.$messages[$code], true, $code);
}

function legacyStop($code, $message)
{
    legacyStatus($code);
    header('Content-Type: text/plain; charset=utf-8');
    exit($message);
}

function legacyInput($fields, $key)
{
    if (!isset($fields[$key]) || !is_string($fields[$key])) return '';
    $value = $fields[$key];
    return function_exists('get_magic_quotes_gpc') && get_magic_quotes_gpc() ? stripslashes($value) : $value;
}

function legacyDirectory()
{
    if (!function_exists('json_decode') || !function_exists('json_encode')) legacyStop(503, '需要 PHP JSON 擴充。');
    $root = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $path = getenv('ACRORED_DATA_DIR');
    if ($path === false && $root) {
        $parent = dirname($root);
        $path = @is_dir($parent.'/acrored-private') ? $parent.'/acrored-private' : $parent.'/private';
    }
    $dir = $path ? @realpath($path) : false;
    if (!$root || !$dir || !is_dir($dir) || !is_writable($dir)) {
        legacyStop(503, '請確認網站根目錄同層的 private 目錄存在，並允許 PHP 讀寫。');
    }
    $dir = str_replace('\\', '/', $dir);
    foreach (array($root, dirname(dirname(__FILE__))) as $public) {
        $prefix = rtrim(str_replace('\\', '/', $public), '/').'/';
        if (stripos($dir.'/', $prefix) === 0) legacyStop(503, '私人目錄必須位於網站外。');
    }
    $mode = getenv('ACRORED_VISIT_STORE');
    if ($mode !== 'file' && (($mode && $mode !== 'auto') || file_exists($dir.'/visits.sqlite3'))) {
        legacyStop(503, '舊版 PHP 僅支援 JSON Lines，請先確認儲存格式。');
    }
    return $dir;
}

function legacyLog($lock)
{
    $path = legacyDirectory().'/visits.jsonl';
    if (is_link($path) || (file_exists($path) && !is_file($path))) legacyStop(503, '訪問紀錄路徑無效。');
    $fp = @fopen($path, 'a+b');
    if (!$fp || !flock($fp, $lock) || !rewind($fp)) legacyStop(503, '無法開啟或鎖定訪問紀錄。');
    return $fp;
}

function legacyCollect()
{
    header('Cache-Control: no-store');
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        legacyStop(405, 'Only GET allowed');
    }
    $title = legacyInput($_GET, 'title');
    $ip = $_SERVER['REMOTE_ADDR'];
    if ((isset($_GET['title']) && !is_string($_GET['title'])) || strlen($title)>1024 ||
        preg_match('//u', $title)!==1 || !filter_var($ip, FILTER_VALIDATE_IP)) legacyStop(400, 'Invalid visit');
    date_default_timezone_set('Asia/Taipei');
    $domain = @gethostbyaddr($ip);
    $json = json_encode(array('time'=>date('Y-m-d H:i:s'), 'ip'=>$ip,
        'domain'=>($domain && $domain !== $ip) ? $domain : '', 'title'=>$title));
    if (!$json) legacyStop(503, '無法編碼紀錄。');
    $fp = legacyLog(LOCK_EX);
    $line = $json."\n";
    if (fseek($fp, 0, SEEK_END) !== 0 || ($offset = ftell($fp)) === false) legacyStop(503, '無法寫入紀錄。');
    if (fwrite($fp, $line) !== strlen($line) || !fflush($fp)) {
        ftruncate($fp, $offset);
        legacyStop(503, '無法寫入紀錄。');
    }
    fclose($fp);
}

function legacyRows($csv)
{
    $fp = legacyLog(LOCK_SH);
    $rows = array();
    if ($csv) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="visit_logs.csv"');
        echo "\xEF\xBB\xBF訪問時間,IP位址,\"Domain Name\",訪問網頁的Title\r\n";
    }
    $n = 0;
    while (($line = fgets($fp)) !== false) {
        $row = json_decode($line, true);
        $fields = array();
        foreach (array('time','ip','domain','title') as $key) {
            if (!isset($row[$key]) || !is_string($row[$key])) legacyStop(503, '紀錄格式錯誤。');
            if ($csv) {
                $s = $row[$key];
                if (preg_match('/^\s*[=+@-]/u', $s)) $s = "'".$s;
                $fields[] = '"'.str_replace('"', '""', $s).'"';
            }
        }
        if ($csv) echo implode(',', $fields)."\r\n";
        else {
            $rows[$n] = $row;
            unset($rows[$n-250]);
            $n++;
        }
    }
    if (!feof($fp)) legacyStop(503, '無法讀取紀錄。');
    fclose($fp);
    return array_reverse($rows);
}

function legacyEqual($a, $b)
{
    if (!is_string($a) || !is_string($b) || strlen($a) !== strlen($b)) return false;
    $diff = 0;
    for ($i=0; $i<strlen($a); $i++) $diff |= ord($a[$i]) ^ ord($b[$i]);
    return $diff === 0;
}

// PBKDF2-HMAC-SHA256, one 32-byte block. The companion verifier is generated
// offline by hash_pbkdf2(), using the full salted bcrypt string as its salt.
function legacyPassword($password, $config)
{
    if (strpos($password, chr(0)) !== false || $password === '' || strlen($password)>72) return false;
    $salt = $config['hash'];
    if (function_exists('hash_pbkdf2')) {
        $value = hash_pbkdf2('sha256', $password, $salt, 600000);
    } else {
        $block = hash_hmac('sha256', $salt.pack('N', 1), $password, true);
        $result = $block;
        for ($i=1; $i<600000; $i++) {
            $block = hash_hmac('sha256', $block, $password, true);
            $result ^= $block;
        }
        $value = bin2hex($result);
    }
    return legacyEqual($config['pbkdf2_sha256_600000'], $value);
}

function legacyAdmin($interactive)
{
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    header('X-Robots-Tag: noindex');
    header("Content-Security-Policy: frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
    header('Referrer-Policy: no-referrer');
    if (empty($_SERVER['HTTPS']) || strtolower($_SERVER['HTTPS']) === 'off') legacyStop(503, '管理需要 HTTPS。');
    $allowed = trim((string)getenv('ACRORED_ADMIN_IPS'));
    if ($allowed !== '' && !in_array($_SERVER['REMOTE_ADDR'], array_map('trim', explode(',', $allowed)), true)) legacyStop(403, 'Forbidden');
    if (!function_exists('hash_hmac') || !function_exists('session_start') || !in_array('sha256', hash_algos())) {
        legacyStop(503, '需要 PHP Hash、SHA-256 及 Session。');
    }
    $dir = legacyDirectory();
    $file = $dir.'/visit-admin.json';
    if (is_link($file) || !is_file($file)) legacyStop(503, '找不到管理帳密設定。');
    if (getenv('ACRORED_ADMIN_USER') !== false || getenv('ACRORED_ADMIN_PASSWORD_HASH') !== false) {
        legacyStop(503, '相容模式僅接受 private/visit-admin.json，請先確認主機帳密設定。');
    }
    $cfg = json_decode(@file_get_contents($file), true);
    if (!is_array($cfg) || !isset($cfg['username'], $cfg['hash'], $cfg['pbkdf2_sha256_600000']) ||
        !is_string($cfg['username']) || $cfg['username']==='' || !is_string($cfg['hash']) ||
        strlen($cfg['hash'])<60 || !is_string($cfg['pbkdf2_sha256_600000']) || !preg_match('/^[a-f0-9]{64}$/D', $cfg['pbkdf2_sha256_600000'])) {
        legacyStop(503, '請更新 private/visit-admin.json 為雙版本管理設定。');
    }
    // Keep old PHP sessions separate from other sites. Accept only signed session IDs.
    $sessions = $dir.'/sessions';
    if (is_link($sessions) || (!is_dir($sessions) && !@mkdir($sessions, 0700) && !is_dir($sessions))) legacyStop(503, '無法建立工作階段目錄。');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_cookies', '0');
    ini_set('session.save_handler', 'files');
    session_save_path($sessions);
    session_name('ACROREDLEGACY');
    session_cache_limiter('');
    if (ini_get('session.use_trans_sid') || ini_get('session.use_cookies') || !ini_get('session.use_only_cookies') || session_save_path() !== $sessions) legacyStop(503, '請檢查 Session 設定。');
    $key = hash_hmac('sha256', $cfg['username'], $cfg['pbkdf2_sha256_600000']);
    $cookie = legacyInput($_COOKIE, 'ACROREDLEGACY');
    if (preg_match('/^([A-Za-z0-9,-]{16,128})[.]([a-f0-9]{64})$/D', $cookie, $m) &&
        legacyEqual(hash_hmac('sha256', 'sid:'.$m[1], $key), $m[2])) session_id($m[1]);
    if (!session_start()) legacyStop(503, '無法啟動工作階段。');
    $now = time();
    $active = isset($_SESSION['seen'], $_SESSION['started']) &&
        $now-$_SESSION['seen']<1800 && $now-$_SESSION['started']<28800;
    if (!$active && isset($_SESSION['started'])) $_SESSION = array();
    $prompt = null;
    $redirect = false;
    if ($interactive && $_SERVER['REQUEST_METHOD']==='POST') {
        legacyCheckToken();
        if (legacyInput($_POST, 'action')==='logout') {
            $_SESSION = array();
            session_destroy();
            header('Set-Cookie: ACROREDLEGACY=; Max-Age=0; Path=/; Secure; HttpOnly; SameSite=Strict');
            header('Location: visit.php?login=1', true, 303);
            exit;
        }
        if (!legacyPassword(legacyInput($_POST, 'password'), $cfg) || !legacyEqual($cfg['username'], legacyInput($_POST, 'username'))) {
            legacyStatus(401);
            $prompt = '帳號或密碼不正確，請重新輸入。';
        } else {
            if (!session_regenerate_id(true)) legacyStop(503, '無法更新工作階段。');
            $_SESSION = array('started'=>$now, 'seen'=>$now);
            $redirect = true;
        }
    } elseif (!$active) {
        if (!$interactive) legacyStop(401, '請登入以管理訪問紀錄。');
        $prompt = '';
    } else $_SESSION['seen'] = $now;
    $id = session_id();
    $_SESSION['csrf'] = hash_hmac('sha256', 'csrf:'.$id, $key);
    header('Set-Cookie: ACROREDLEGACY='.$id.'.'.hash_hmac('sha256', 'sid:'.$id, $key).'; Path=/; Secure; HttpOnly; SameSite=Strict');
    session_write_close();
    if ($redirect) {
        header('Location: visit.php?login=1', true, 303);
        exit;
    }
    return $prompt;
}

function legacyCheckToken()
{
    if (empty($_SESSION['csrf']) || !legacyEqual($_SESSION['csrf'], legacyInput($_POST, 'csrf'))) legacyStop(403, '工作階段已失效，請重新登入。');
}

function legacyDownload()
{
    legacyAdmin(false);
    if ($_SERVER['REQUEST_METHOD']!=='GET') legacyStop(405, 'Only GET allowed');
    if (legacyInput($_GET, 'download')!=='1') {
        header('Content-Type: application/json; charset=utf-8');
        echo '{"downloadUrl":"visit_log_download.php?download=1"}';
    } else legacyRows(true);
}

function legacyClear()
{
    legacyAdmin(false);
    if ($_SERVER['REQUEST_METHOD']!=='POST') legacyStop(405, 'Only POST allowed');
    legacyCheckToken();
    if (legacyInput($_POST, 'confirm')!=='1') legacyStop(403, 'Confirmation required');
    $fp = legacyLog(LOCK_EX);
    if (!ftruncate($fp, 0) || !fflush($fp)) legacyStop(503, '無法清除紀錄。');
    fclose($fp);
    if (legacyInput($_POST, 'return')==='visit') header('Location: visit.php?login=1', true, 303);
    else {
        header('Content-Type: application/json; charset=utf-8');
        echo '{"success":true,"message":"Logs cleared successfully"}';
    }
}
