<?php

declare(strict_types=1);

function ipLocationResponse(mixed $input): array
{
    $ip = is_string($input) ? trim($input) : '';
    if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
        return ['success' => false, 'error' => $ip === '' ? '請提供 IP 地址參數 (ip)' : '無效的 IP 地址格式'];
    }

    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
        return ['success' => true, 'ip' => $ip, 'country' => '本地網路', 'city' => '本地網路', 'region' => '本地網路'];
    }

    $key = getenv('IP2LOCATION_API_KEY');
    if (!$key) {
        return ['success' => false, 'ip' => $ip, 'error' => '查詢失敗: 缺少 IP2LOCATION_API_KEY 環境變數'];
    }

    $url = 'https://api.ip2location.io/?' . http_build_query(['key' => $key, 'ip' => $ip]);
    if (function_exists('curl_init')) {
        $request = curl_init($url);
        curl_setopt_array($request, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $body = curl_exec($request);
        $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    } else {
        $context = stream_context_create([
            'http' => ['timeout' => 10, 'follow_location' => 0],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $body = ini_get('allow_url_fopen') ? @file_get_contents($url, false, $context) : false;
        preg_match('~^HTTP/\S+\s+(\d{3})~', $http_response_header[0] ?? '', $matches);
        $status = (int) ($matches[1] ?? 0);
    }

    $data = $status === 200 && is_string($body) ? json_decode($body, true) : null;
    if (!is_array($data) || isset($data['error']) || !is_string($data['country_name'] ?? null)) {
        return ['success' => false, 'ip' => $ip, 'error' => '查詢失敗: 地理位置服務暫時無法使用'];
    }

    $city = is_string($data['city_name'] ?? null) && $data['city_name'] !== '' ? $data['city_name'] : '未知';
    $region = is_string($data['region_name'] ?? null) && !in_array($data['region_name'], ['', '未知'], true) ? $data['region_name'] : $city;
    return ['success' => true, 'ip' => $ip, 'country' => $data['country_name'] ?: '未知', 'city' => $city, 'region' => $region];
}
