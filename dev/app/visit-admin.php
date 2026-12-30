<?php

declare(strict_types=1);

require_once __DIR__ . '/visit-store.php';

function requireVisitAdmin(): void
{
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    header('Content-Type: text/plain; charset=utf-8');
    $https = !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off';
    $localDev = PHP_SAPI === 'cli-server' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    $username = getenv('ACRORED_ADMIN_USER');
    $hash = getenv('ACRORED_ADMIN_PASSWORD_HASH');
    if ((!$https && !$localDev) || !$username || !$hash || !password_get_info($hash)['algo']) {
        http_response_code(503);
        exit('訪問紀錄管理尚未啟用。');
    }

    if (!hash_equals($username, $_SERVER['PHP_AUTH_USER'] ?? '') || !password_verify($_SERVER['PHP_AUTH_PW'] ?? '', $hash)) {
        header('WWW-Authenticate: Basic realm="AcroRed Visit Logs", charset="UTF-8"');
        http_response_code(401);
        exit('請登入以管理訪問紀錄。');
    }
}

function visitCsrfToken(): string
{
    session_name('ACROREDVISIT');
    session_cache_limiter('');
    if (!session_start([
        'use_strict_mode' => true,
        'cookie_httponly' => true,
        'cookie_secure' => !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off',
        'cookie_samesite' => 'Strict',
    ])) {
        http_response_code(503);
        exit('訪問紀錄管理工作階段無法啟動。');
    }
    $token = $_SESSION['visit_csrf'] ??= bin2hex(random_bytes(32));
    session_write_close();
    return $token;
}
