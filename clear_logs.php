<?php
header('Content-Type: application/json');

// 檢查是否為 POST 請求
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo '{"error": "Only POST method allowed"}';
    exit;
}

$jsonFile = 'log/visit.json';

// 清空 visit.json 檔案，寫入空陣列
$result = file_put_contents($jsonFile, '[]');

if ($result !== false) {
    echo '{"success": true, "message": "Logs cleared successfully"}';
} else {
    echo '{"error": "Failed to clear logs"}';
}
?>
