<?php

declare(strict_types=1);
if (!defined('ACRORED_VISIT_ENTRY')) exit;

require_once __DIR__ . '/visit-admin.php';

$interactive = ($_GET['login'] ?? '') === '1';
$prompt = requireVisitAdmin($interactive);
if ($prompt === null) {
    try {
        $rows = recentVisits();
    } catch (Throwable $error) {
        visitStoreError($error);
    }
}
$token = visitCsrfToken();
