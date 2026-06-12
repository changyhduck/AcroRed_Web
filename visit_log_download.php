<?php
header('Content-Type: application/json');

// 檢查 JSON 函數是否可用
if (!function_exists('json_decode')) {
    echo '{"error": "JSON functions not available"}';
    exit;
}

// 讀取 visit.json 檔案
$jsonFile = 'log/visit.json';

if (!file_exists($jsonFile)) {
    echo '{"error": "Log file not found"}';
    exit;
}

$jsonData = file_get_contents($jsonFile);
$visitLogs = json_decode($jsonData, true);

if (!$visitLogs) {
    echo '{"error": "Invalid JSON data"}';
    exit;
}

// 生成唯一檔案名稱
$timestamp = date('Y-m-d_H-i-s');
$filename = "visit_logs_" . $timestamp . ".csv";
$filepath = "log/" . $filename;

// 創建 CSV 檔案 (PHP 5.2 相容)
$csvFile = fopen($filepath, 'w');

if (!$csvFile) {
    echo '{"error": "Cannot create file"}';
    exit;
}

// 寫入 BOM 以支援中文
fwrite($csvFile, "\xEF\xBB\xBF");

// 寫入表頭
$headers = array('訪問時間', 'IP位址', 'Domain Name', '訪問網頁的Title');
fputcsv($csvFile, $headers);

// 寫入資料
foreach ($visitLogs as $log) {
    $values = array(
        isset($log['time']) ? $log['time'] : '',
        isset($log['ip']) ? $log['ip'] : '',
        isset($log['domain']) ? $log['domain'] : '',
        isset($log['title']) ? $log['title'] : ''
    );
    fputcsv($csvFile, $values);
}

fclose($csvFile);

// 回傳檔案下載 URL
$downloadUrl = $filepath;
echo '{"downloadUrl": "' . $downloadUrl . '"}';
?>
