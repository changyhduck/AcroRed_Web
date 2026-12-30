<?php

declare(strict_types=1);
if (!defined('ACRORED_VISIT_ENTRY')) exit;

require_once __DIR__ . '/visit-admin.php';

requireVisitAdmin();
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('{"error":"Only POST method allowed"}');
}

if (!visitValidToken() || ($_POST['confirm'] ?? '') !== '1') {
    http_response_code(403);
    exit('{"error":"Confirmation required"}');
}

try {
    $store = openVisitStore();
    if ($store instanceof VisitFile) {
        $store->clear();
    } else {
        $store->exec('DELETE FROM visits');
    }
} catch (Throwable $error) {
    visitStoreError($error);
}

if (($_POST['return'] ?? '') === 'visit') {
    header('Location: visit.php?login=1', true, 303);
    exit;
}
echo '{"success":true,"message":"Logs cleared successfully"}';
