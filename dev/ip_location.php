<?php

declare(strict_types=1);

require_once __DIR__ . '/app/ip-location.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(ipLocationResponse($_GET['ip'] ?? null), JSON_UNESCAPED_UNICODE);
