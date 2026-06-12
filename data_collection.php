<?php
// data_collection.php
// 收集訪問者IP、Domain Name，寫入visit.json

date_default_timezone_set('Asia/Taipei');
$ip = $_SERVER['REMOTE_ADDR'];
$domain = gethostbyaddr($ip);
$time = date('Y-m-d H:i:s');
$title = isset($_GET['title']) ? $_GET['title'] : '';

// 如果查不到domain就直接用IP
if ($domain === $ip) {
    $domain = '';
}

$record = array(
    'time' => $time,
    'ip' => $ip,
    'domain' => $domain,
    'title' => $title
);

$file = 'log/visit.json';
if (file_exists($file)) {
    $data = json_decode(file_get_contents($file), true);
    if (!is_array($data)) $data = array();
} else {
    $data = array();
}
$data[] = $record;
file_put_contents($file, json_encode($data));
// 不回傳任何值
?>
