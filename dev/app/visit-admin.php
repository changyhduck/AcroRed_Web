<?php

declare(strict_types=1);

require_once __DIR__ . '/visit-store.php';

function visitUnavailable(string $message): never
{
    http_response_code(503);
    exit($message);
}

function visitCredentials(): array
{
    $user = getenv('ACRORED_ADMIN_USER');
    $hash = getenv('ACRORED_ADMIN_PASSWORD_HASH');
    if ($user === false && $hash === false) {
        $file = visitDataDirectory() . '/visit-admin.json';
        if (is_file($file) && !is_link($file) && is_readable($file)) {
            $config = json_decode(file_get_contents($file), true);
            $user = $config['username'] ?? null;
            $hash = $config['hash'] ?? null;
        }
    }
    if (!is_string($user) || $user === '' || !is_string($hash) || !password_get_info($hash)['algo']) {
        visitUnavailable('尚未設定管理帳號或密碼雜湊，請聯絡網站管理員。');
    }
    return [$user, $hash];
}

function visitCsrfToken(): string
{
    return $_SESSION['visit_csrf'] ??= bin2hex(random_bytes(32));
}

function visitValidToken(): bool
{
    $token = $_POST['csrf'] ?? null;
    return is_string($token) && hash_equals(visitCsrfToken(), $token);
}

// Only the interactive visit.php entry may receive a login prompt instead of exiting.
function requireVisitAdmin(bool $interactive = false): ?string
{
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
    header('Referrer-Policy: no-referrer');
    header('Content-Type: text/plain; charset=utf-8');
    $https = !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $localDev = PHP_SAPI === 'cli-server' && in_array($ip, ['127.0.0.1', '::1'], true);
    if (!$https && !$localDev) visitUnavailable('訪問紀錄管理需要 HTTPS，請確認網站使用安全連線。');
    $allowed = trim((string) getenv('ACRORED_ADMIN_IPS'));
    if ($allowed !== '' && !in_array($ip, array_map('trim', explode(',', $allowed)), true)) {
        http_response_code(403);
        exit('此來源未獲授權。');
    }
    try {
        visitDataDirectory();
        [$user, $hash] = visitCredentials();
    } catch (Throwable $error) {
        error_log('AcroRed visit setup: ' . $error->getMessage());
        visitUnavailable('請網站管理員檢查網站目錄外的 ACRORED_DATA_DIR 及讀寫權限。');
    }

    session_name('ACROREDVISIT');
    session_cache_limiter('');
    if (!session_start([
        'use_strict_mode' => true, 'use_only_cookies' => true,
        'cookie_httponly' => true, 'cookie_secure' => $https, 'cookie_samesite' => 'Strict',
    ])) visitUnavailable('訪問紀錄管理工作階段無法啟動。');

    $now = time();
    $key = hash_hmac('sha256', $user, $hash);
    $active = hash_equals($key, $_SESSION['visit_key'] ?? '')
        && $now - ($_SESSION['visit_seen'] ?? 0) < 1800
        && $now - ($_SESSION['visit_started'] ?? 0) < 28800;
    if (!$active) $_SESSION = array_intersect_key($_SESSION, ['visit_csrf' => true]);

    if ($interactive && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!visitValidToken()) {
            http_response_code(403);
            exit('工作階段已失效，請重新開啟 visit.html。');
        }
        if (($_POST['action'] ?? '') === 'logout') {
            $_SESSION = [];
            session_destroy();
            setcookie(session_name(), '', ['expires' => 1, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
        } else {
            $name = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            if (!is_string($name) || !is_string($password) || !password_verify($password, $hash) || !hash_equals($user, $name)) {
                http_response_code(401);
                return '帳號或密碼不正確，請重新輸入。';
            }
            if (!session_regenerate_id(true)) visitUnavailable('無法建立安全的登入工作階段。');
            $_SESSION = ['visit_key' => $key, 'visit_seen' => $now, 'visit_started' => $now];
        }
        header('Location: visit.php?login=1', true, 303);
        exit;
    }
    if ($active) {
        $_SESSION['visit_seen'] = $now;
    } elseif ($interactive) {
        return '';
    } elseif (!hash_equals($user, $_SERVER['PHP_AUTH_USER'] ?? '') || !password_verify($_SERVER['PHP_AUTH_PW'] ?? '', $hash)) {
        // Compatibility for existing Basic-auth clients. Never turn Basic into a persistent login.
        header('WWW-Authenticate: Basic realm="AcroRed Visit Logs", charset="UTF-8"');
        http_response_code(401);
        exit('請登入以管理訪問紀錄。');
    }
    visitCsrfToken();
    session_write_close();
    return null;
}
