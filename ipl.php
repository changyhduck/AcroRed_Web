<?php
header('Content-Type: application/json; charset=utf-8');

if (!defined('JSON_UNESCAPED_UNICODE')) define('JSON_UNESCAPED_UNICODE', 0);

$inputIP = isset($_GET['ip']) ? trim($_GET['ip']) : '';

if (empty($inputIP)) {
    echo json_encode(['success'=>false,'error'=>'請提供 IP 地址參數 (ip)']);
    exit;
}

if (!filter_var($inputIP, FILTER_VALIDATE_IP)) {
    echo json_encode(['success'=>false,'error'=>'無效的 IP 地址格式']);
    exit;
}

if ($inputIP === '127.0.0.1' || $inputIP === '::1' ||
    preg_match('/^192\.168\./', $inputIP) ||
    preg_match('/^10\./', $inputIP) ||
    preg_match('/^172\.(1[6-9]|2[0-9]|3[0-1])\./', $inputIP)) {

    echo json_encode([
        'success'=>true,
        'ip'=>$inputIP,
        'country'=>'本地網路',
        'city'=>'本地網路',
        'region'=>'本地網路'
    ]);
    exit;
}

try {
    $apiKey = getenv('IP2LOCATION_API_KEY');
    if (!$apiKey) throw new Exception('缺少 IP2LOCATION_API_KEY 環境變數');
    $apiUrl = "https://api.ip2location.io/?key=" . rawurlencode($apiKey) . "&ip=" . rawurlencode($inputIP);
    $response = false;

    if (ini_get('allow_url_fopen')) {
        $context = stream_context_create(array(
            'http' => array('timeout'=>10,'user_agent'=>'PHP-IP-Location-Checker/1.0'),
            'ssl' => array('verify_peer'=>false,'verify_peer_name'=>false)
        ));
        $response = @file_get_contents($apiUrl, false, $context);
    }

    if ($response === false && function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_USERAGENT, 'PHP-IP-Location-Checker/1.0');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $response = curl_exec($ch);
        curl_close($ch);
    }

    if ($response === false) throw new Exception('無法連接到地理位置服務');

    $locationData = @json_decode($response, true);
    if ($locationData === null) throw new Exception('返回無效資料');

    $country = isset($locationData['country_name']) ? $locationData['country_name'] : '未知';
    $city = isset($locationData['city_name']) ? $locationData['city_name'] : '未知';
    $region = isset($locationData['region_name']) ? $locationData['region_name'] : $city;

    echo json_encode(['success'=>true,'ip'=>$inputIP,'country'=>$country,'city'=>$city,'region'=>$region]);

} catch (Exception $e) {
    echo json_encode(['success'=>false,'error'=>'查詢失敗: '.$e->getMessage(),'ip'=>$inputIP]);
}
?>
