<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$port = filter_var($argv[1] ?? '8000', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 65535],
]);
if ($argc > 2 || $port === false) {
    fwrite(STDERR, "Usage: php scripts/serve.php [port]\n");
    exit(1);
}

$root = dirname(__DIR__);
if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    fwrite(STDERR, "The local server requires the pdo_sqlite extension.\n");
    exit(1);
}

$dataDirectory = getenv('ACRORED_DATA_DIR');
if ($dataDirectory === false || $dataDirectory === '') {
    $dataDirectory = sys_get_temp_dir() . '/acrored-' . substr(hash('sha256', $root), 0, 16);
    if (!is_dir($dataDirectory) && !@mkdir($dataDirectory, 0700) && !is_dir($dataDirectory)) {
        fwrite(STDERR, "Could not create the private local data directory.\n");
        exit(1);
    }
    putenv('ACRORED_DATA_DIR=' . $dataDirectory);
}

require_once $root . '/app/visit-store.php';
try {
    openVisitStore();
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}

$ini = php_ini_loaded_file();
$config = $ini === false ? [] : ['-c', $ini];
$server = proc_open(
    [PHP_BINARY, ...$config, '-S', "127.0.0.1:{$port}", '-t', $root, $root . '/scripts/local-router.php'],
    [STDIN, STDOUT, STDERR],
    $pipes,
    $root
);
exit($server === false ? 1 : proc_close($server));
