<?php

declare(strict_types=1);
if (!defined('ACRORED_VISIT_ENTRY')) exit;

require_once __DIR__ . '/visit-admin.php';

requireVisitAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

if (($_GET['download'] ?? '') !== '1') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['downloadUrl' => 'visit_log_download.php?download=1']);
    exit;
}

try {
    $store = openVisitStore();
    $rows = $store instanceof VisitFile ? $store->rows() : $store->query('SELECT time, ip, domain, title FROM visits ORDER BY id');
} catch (Throwable $error) {
    visitStoreError($error);
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="visit_logs.csv"');
$output = fopen('php://output', 'wb');
fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, ['訪問時間', 'IP位址', 'Domain Name', '訪問網頁的Title'], escape: '');
foreach ($rows as $row) {
    // 試算表可能將以運算符號開頭的文字解讀為公式。
    $values = array_map(static fn (string $value): string => preg_match('/^\s*[=+@-]/u', $value) === 1 ? "'" . $value : $value, $row);
    fputcsv($output, $values, escape: '');
}
fclose($output);
