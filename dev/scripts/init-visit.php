<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once dirname(__DIR__) . '/app/visit-store.php';

umask(0077);
$user = trim($argv[1] ?? '');
if ($user === '' || stream_isatty(STDIN)) {
    fwrite(STDERR, "請指定管理帳號，並從標準輸入提供密碼。請勿將密碼放在命令列。\n");
    exit(1);
}
try {
    $hosted = ($argv[2] ?? '') === '--public-log';
    if ($hosted) {
        define('ACRORED_VISIT_ENTRY', true);
        require dirname(__DIR__) . '/app/visit-mode.php';
        $base = isset($argv[3]) ? realpath($argv[3]) : false;
        if (!$base || !is_dir($base)) throw new RuntimeException('請指定已存在的首次上傳暫存目錄。');
        $directory = $base . '/log';
    } else {
        $directory = visitDataDirectory();
    }
    $password = rtrim((string) fgets(STDIN), "\r\n");
    if (strlen($password) < 12 || strlen($password) > 72) {
        throw new RuntimeException('密碼長度須為 12 至 72 位元組。');
    }
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $data = json_encode([
        'username' => $user,
        'hash' => $hash,
        'pbkdf2_sha256_600000' => hash_pbkdf2('sha256', $password, $hash, 600000),
    ], JSON_THROW_ON_ERROR);
    if ($hosted) {
        // Never merge into an existing installation or publish credentials with normal updates.
        if (!@mkdir($directory, 0700)) throw new RuntimeException('無法建立 log 或目錄已存在，未覆寫。');
        foreach (['index.html' => '<!doctype html><title>404</title>',
                  'config.php' => VISIT_GUARD . str_replace('<', '\\u003c', $data) . "\n"] as $name => $bytes) {
            $fp = @fopen($directory . '/' . $name, 'xb');
            if (!$fp || fwrite($fp, $bytes) !== strlen($bytes) || !fclose($fp)) {
                throw new RuntimeException('初始化未完成，請勿上傳不完整的 log。');
            }
        }
        echo "已建立 log/index.html 和 log/config.php，無需 .htaccess。\n";
        exit;
    }
    $store = ($argv[2] ?? '') === '--credentials-only' ? null : openVisitStore();
    $file = @fopen($directory . '/visit-admin.json', 'xb');
    if (!$file) throw new RuntimeException('設定已存在或無法建立，未覆寫管理帳密。');
    if (fwrite($file, $data) !== strlen($data) || !fclose($file)) throw new RuntimeException('寫入失敗，請檢查私有目錄。');
    if ($store === null) {
        echo "已建立管理設定檔，未建立訪問紀錄。\n";
        exit;
    }
    $type = $store instanceof VisitFile ? 'JSON Lines' : 'SQLite';
    echo "管理帳號及 {$type} 訪問紀錄已初始化。\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
