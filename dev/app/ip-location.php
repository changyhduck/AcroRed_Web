<?php
// Keep this shared implementation parseable by PHP 5.2.17.
function ipLocationPublic($ip)
{
    // PHP 5.2 has no FILTER_FLAG_GLOBAL_RANGE, and inet_pton is not always available.
    if (strpos($ip, ':') === false) {
        list($a, $b, $c) = array_map('intval', explode('.', $ip));
        if (in_array($a, array(0, 10, 127), true) || $a >= 224) return false;
        if ($a === 100 && $b >= 64 && $b <= 127) return false;
        if ($a === 169 && $b === 254) return false;
        if ($a === 172 && $b >= 16 && $b <= 31) return false;
        if ($a === 192 && ($b === 168 || ($b === 0 && ($c === 0 || $c === 2)) || ($b === 88 && $c === 99))) return false;
        if ($a === 198 && ($b === 18 || $b === 19 || ($b === 51 && $c === 100))) return false;
        return !($a === 203 && $b === 0 && $c === 113);
    }
    // Only globally routable unicast candidates. Exclude mapped, transition and documentation ranges.
    $parts = explode(':', $ip);
    $first = hexdec($parts[0]);
    $second = hexdec($parts[1]);
    if ($first < 0x2000 || $first > 0x3fff || $first === 0x2002) return false;
    if ($first === 0x2001 && ($second < 0x200 || $second === 0xdb8)) return false;
    return !($first === 0x3fff && $second < 0x1000);
}

function ipLocationFetch($ip, $key)
{
    $url = 'https://api.ip2location.io/?ip=' . rawurlencode($ip);
    $headers = array('Accept: application/json');
    if ($key !== '') {
        if (preg_match('/[\x00-\x20\x7f]/', $key)) return false;
        $headers[] = 'Authorization: Bearer ' . $key;
    }
    if (function_exists('curl_init')) {
        $request = curl_init($url);
        if (!$request || !curl_setopt_array($request, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headers
        ))) return false;
        // libcurl defaults to no redirects. PHP 5.2 forbids setting FOLLOWLOCATION under open_basedir.
        $body = curl_exec($request);
        $status = curl_getinfo($request, CURLINFO_HTTP_CODE);
    } elseif (version_compare(PHP_VERSION, '8.1', '>=') && ini_get('allow_url_fopen')) {
        $context = stream_context_create(array(
            'http' => array('timeout'=>10, 'follow_location'=>0, 'header'=>implode("\r\n", $headers)),
            'ssl' => array('verify_peer'=>true, 'verify_peer_name'=>true)
        ));
        $stream = @fopen($url, 'rb', false, $context);
        if (!$stream) return false;
        $metadata = stream_get_meta_data($stream);
        $response = $metadata['wrapper_data'];
        $body = stream_get_contents($stream, 65536);
        fclose($stream);
        if (empty($response[0]) || !preg_match('~^HTTP/\S+\s+(\d{3})~', $response[0], $matches)) return false;
        $status = (int)$matches[1];
    } else {
        return false;
    }
    return $status === 200 && is_string($body) ? json_decode($body, true) : false;
}

function ipLocationKind($ip)
{
    if ($ip === '' || strlen($ip) > 45 || !preg_match('/^[0-9a-fA-F:.]+$/D', $ip) ||
        (strpos($ip, '.') !== false && preg_match('/(?:^|[.:])0[0-9]+(?:\.|$)/D', $ip)) ||
        !filter_var($ip, FILTER_VALIDATE_IP)) {
        return 'invalid';
    }
    if (!ipLocationPublic($ip) || (defined('FILTER_FLAG_GLOBAL_RANGE') && !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE))) {
        return 'local';
    }
    return 'public';
}

function ipLocationResponse($input)
{
    $ip = is_string($input) ? trim($input, " \t\n\r") : '';
    $kind = ipLocationKind($ip);
    if ($kind === 'invalid') {
        return array('success'=>false, 'error'=>$ip === '' ? '請提供 IP 地址參數 (ip)' : '無效的 IP 地址格式');
    }
    if ($kind === 'local') {
        return array('success'=>true, 'ip'=>$ip, 'country'=>'本地網路', 'city'=>'本地網路', 'region'=>'本地網路');
    }
    $key = trim((string)getenv('IP2LOCATION_API_KEY'));
    if (!function_exists('curl_init') && version_compare(PHP_VERSION, '8.1', '<')) {
        return array('success'=>false, 'ip'=>$ip, 'error'=>'公開 IP 查詢需要支援 HTTPS 的 PHP cURL 擴充。');
    }
    $data = ipLocationFetch($ip, $key);
    if (!is_array($data) || isset($data['error']) || !isset($data['country_name']) || !is_string($data['country_name'])) {
        return array('success'=>false, 'ip'=>$ip, 'error'=>'查詢失敗: 地理位置服務暫時無法使用');
    }
    $city = isset($data['city_name']) && is_string($data['city_name']) && $data['city_name'] !== '' ? $data['city_name'] : '未知';
    $region = isset($data['region_name']) && is_string($data['region_name']) && !in_array($data['region_name'], array('', '未知'), true) ? $data['region_name'] : $city;
    return array('success'=>true, 'ip'=>$ip, 'country'=>$data['country_name'] !== '' ? $data['country_name'] : '未知', 'city'=>$city, 'region'=>$region);
}
