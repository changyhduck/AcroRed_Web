<?php

declare(strict_types=1);
if (!defined('ACRORED_VISIT_ENTRY')) exit;

require_once __DIR__ . '/visit-store.php';

header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

$title = $_GET['title'] ?? '';
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!is_string($title) || strlen($title) > 1024 || preg_match('//u', $title) !== 1 || !filter_var($ip, FILTER_VALIDATE_IP)) {
    http_response_code(400);
    exit;
}

$domain = gethostbyaddr($ip);
$time = new DateTimeImmutable('now', new DateTimeZone('Asia/Taipei'));
try {
    visitInsert(openVisitStore())->execute([
        'time' => $time->format('Y-m-d H:i:s'),
        'ip' => $ip,
        'domain' => $domain === false || $domain === $ip ? '' : $domain,
        'title' => $title,
    ]);
} catch (Throwable $error) {
    visitStoreError($error);
}
