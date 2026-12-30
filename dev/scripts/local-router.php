<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$root = realpath($_SERVER['DOCUMENT_ROOT']);
$page = preg_match('~^/(?:[a-z_]+\.html|(?:en|zh-hans)/(?:[a-z_]+\.html)?)$~D', $path) === 1;
$endpoint = in_array($path, ['/visit.php', '/data_collection.php', '/visit_log_download.php', '/clear_logs.php', '/ip_location.php', '/ipl.php'], true);
$publicAsset = preg_match('~^/(?:assets/(?:css|js)|(?:zh-hans/)?pic|download)/[^/\\\\]+$~D', $path) === 1
    && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'mp4', 'pdf'], true);
if ($path === '/' || $page || $endpoint || $publicAsset) {
    $file = realpath($root . $path);
    if ($file !== false && ($file === $root || str_starts_with($file, $root . DIRECTORY_SEPARATOR))) return false;
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo '找不到頁面。';
