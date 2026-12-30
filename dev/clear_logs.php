<?php

declare(strict_types=1);

require_once __DIR__ . '/app/visit-admin.php';

requireVisitAdmin();
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('{"error":"Only POST method allowed"}');
}

$token = $_POST['csrf'] ?? '';
if (!is_string($token) || !hash_equals(visitCsrfToken(), $token) || ($_POST['confirm'] ?? '') !== '1') {
    http_response_code(403);
    exit('{"error":"Confirmation required"}');
}

try {
    openVisitStore()->exec('DELETE FROM visits');
} catch (Throwable $error) {
    visitStoreError($error);
}

if (($_POST['return'] ?? '') === 'visit') {
    header('Location: visit.php', true, 303);
    exit;
}
echo '{"success":true,"message":"Logs cleared successfully"}';
