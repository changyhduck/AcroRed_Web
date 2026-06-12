<?php
// ip_location.php
// 查詢 IP 地址的地理位置，返回國家、都市、區域

header('Content-Type: application/json; charset=utf-8');

// 獲取輸入的 IP 地址
$inputIP = isset($_GET['ip']) ? trim($_GET['ip']) : '';

if (empty($inputIP)) {
    echo json_encode([
        'success' => false,
        'error' => '請提供 IP 地址參數 (ip)'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 驗證 IP 地址格式
if (!filter_var($inputIP, FILTER_VALIDATE_IP)) {
    echo json_encode([
        'success' => false,
        'error' => '無效的 IP 地址格式'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 跳過本地 IP
if ($inputIP === '127.0.0.1' || $inputIP === '::1' ||
    preg_match('/^192\.168\./', $inputIP) ||
    preg_match('/^10\./', $inputIP) ||
    preg_match('/^172\.(1[6-9]|2[0-9]|3[0-1])\./', $inputIP)) {

    echo json_encode([
        'success' => true,
        'ip' => $inputIP,
        'country' => '本地網路',
        'city' => '本地網路',
        'region' => '本地網路'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // 使用 ip2location.io API 查詢地理位置
    $apiKey = getenv('IP2LOCATION_API_KEY');
    if (!$apiKey) {
        throw new Exception('缺少 IP2LOCATION_API_KEY 環境變數');
    }
    $apiUrl = "https://api.ip2location.io/?key=" . rawurlencode($apiKey) . "&ip=" . rawurlencode($inputIP);

    $response = false;
    $errorMsg = '';

    // 首先嘗試 file_get_contents
    if (ini_get('allow_url_fopen')) {
        $context = stream_context_create([
            'http' => [
                'timeout' => 10,
                'user_agent' => 'PHP-IP-Location-Checker/1.0'
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false
            ]
        ]);
        $response = @file_get_contents($apiUrl, false, $context);
        if ($response === false) {
            $errorMsg .= 'file_get_contents 失敗; ';
        }
    } else {
        $errorMsg .= 'allow_url_fopen 未啟用; ';
    }

    // 如果失敗，使用 cURL
    if ($response === false && function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $apiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_USERAGENT => 'PHP-IP-Location-Checker/1.0',
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($response === false) {
            $errorMsg .= "cURL 失敗: {$curlError}; ";
        } elseif ($httpCode !== 200) {
            $errorMsg .= "HTTP {$httpCode}; ";
        }
    } elseif ($response === false) {
        $errorMsg .= 'cURL 不可用; ';
    }

    if ($response === false) {
        throw new Exception('無法連接到地理位置服務 (' . $errorMsg . ')');
    }

    $locationData = @json_decode($response, true);

    if ($locationData === null) {
        throw new Exception('地理位置服務返回無效數據');
    }

    // 檢查錯誤
    if (isset($locationData['error'])) {
        throw new Exception('API 錯誤: ' . $locationData['error']);
    }

    // 提取地理位置信息
    $country = isset($locationData['country_name']) ? $locationData['country_name'] : '未知';
    $city = isset($locationData['city_name']) ? $locationData['city_name'] : '未知';
    $region = isset($locationData['region_name']) ? $locationData['region_name'] : '未知';

    // 如果沒有區域信息，使用城市作為區域
    if ($region === '未知' && $city !== '未知') {
        $region = $city;
    }

    echo json_encode([
        'success' => true,
        'ip' => $inputIP,
        'country' => $country,
        'city' => $city,
        'region' => $region
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => '查詢失敗: ' . $e->getMessage(),
        'ip' => $inputIP
    ], JSON_UNESCAPED_UNICODE);
}
?>
