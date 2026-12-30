<?php
require_once dirname(__FILE__) . '/app/ip-location.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(ipLocationResponse(isset($_GET['ip']) ? $_GET['ip'] : null));
