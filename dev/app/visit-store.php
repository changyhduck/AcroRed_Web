<?php

declare(strict_types=1);

function openVisitStore(): PDO
{
    $configured = getenv('ACRORED_DATA_DIR');
    $directory = $configured === false || $configured === '' ? false : realpath($configured);
    if ($directory === false || !is_dir($directory) || !is_writable($directory)) {
        throw new RuntimeException('ACRORED_DATA_DIR must be an existing writable directory.');
    }

    $normalize = static function (string $path): string {
        $path = rtrim(str_replace('\\', '/', $path), '/') . '/';
        return PHP_OS_FAMILY === 'Windows' ? strtolower($path) : $path;
    };
    foreach ([dirname(__DIR__), $_SERVER['DOCUMENT_ROOT'] ?? ''] as $candidate) {
        $publicRoot = $candidate === '' ? false : realpath($candidate);
        if ($publicRoot !== false && str_starts_with($normalize($directory), $normalize($publicRoot))) {
            throw new RuntimeException('ACRORED_DATA_DIR must be outside the website roots.');
        }
    }

    $filename = $directory . '/visits.sqlite3';
    if (is_link($filename)) {
        throw new RuntimeException('The visit database must be a regular file in ACRORED_DATA_DIR.');
    }

    $database = new PDO('sqlite:' . $filename, options: [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $database->exec('PRAGMA busy_timeout = 5000');
    $database->exec('CREATE TABLE IF NOT EXISTS visits (
        id INTEGER PRIMARY KEY,
        time TEXT NOT NULL,
        ip TEXT NOT NULL,
        domain TEXT NOT NULL,
        title TEXT NOT NULL
    )');
    return $database;
}

function visitInsert(PDO $database): PDOStatement
{
    return $database->prepare('INSERT INTO visits (time, ip, domain, title) VALUES (:time, :ip, :domain, :title)');
}

function visitStoreError(Throwable $error): never
{
    error_log('AcroRed visit store: ' . $error->getMessage());
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    exit('訪問紀錄暫時無法使用。');
}
