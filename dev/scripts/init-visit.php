<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once dirname(__DIR__) . '/app/visit-store.php';

umask(0077);
$user = trim($argv[1] ?? '');
if ($user === '' || stream_isatty(STDIN)) {
    fwrite(STDERR, "請指定管理帳號，並從標準輸入提供密碼。請勿將密碼放在命令列。\n");
    exit(1);
}
try {
    $directory = visitDataDirectory();
    $password = rtrim((string) fgets(STDIN), "\r\n");
    if (strlen($password) < 12 || strlen($password) > 72) {
        throw new RuntimeException('密碼長度須為 12 至 72 位元組。');
    }
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $data = json_encode([
        'username' => $user,
        'hash' => $hash,
        'pbkdf2_sha256_600000' => hash_pbkdf2('sha256', $password, $hash, 600000),
    ], JSON_THROW_ON_ERROR);
    $store = ($argv[2] ?? '') === '--credentials-only' ? null : openVisitStore();
    $file = @fopen($directory . '/visit-admin.json', 'xb');
    if (!$file) throw new RuntimeException('設定已存在或無法建立，未覆寫管理帳密。');
    if (fwrite($file, $data) !== strlen($data) || !fclose($file)) throw new RuntimeException('寫入失敗，請檢查私有目錄。');
    if ($store === null) {
        echo "已建立管理設定檔，未建立訪問紀錄。\n";
        exit;
    }
    $type = $store instanceof VisitFile ? 'JSON Lines' : 'SQLite';
    echo "管理帳號及 {$type} 訪問紀錄已初始化。\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
