<?php

declare(strict_types=1);

function visitDataDirectory(): string
{
    $configured = getenv('ACRORED_DATA_DIR');
    // Shared hosting can provide a private sibling of public_html without setting env vars.
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    if ($configured === false && !empty($_SERVER['DOCUMENT_ROOT']) && $docRoot !== '') {
        // Preserve existing installations even when the host already provides private/.
        $legacy = dirname($docRoot) . '/acrored-private';
        $configured = is_dir($legacy) ? $legacy : dirname($docRoot) . '/private';
    }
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

    return $directory;
}

// Append-only JSON Lines for hosts without SQLite. Readers and writers share the same lock.
final class VisitFile
{
    private $stream;

    public function __construct(string $path)
    {
        if (is_link($path) || (file_exists($path) && !is_file($path))) {
            throw new RuntimeException('Invalid visit file.');
        }
        $this->stream = fopen($path, 'c+b');
        if (!$this->stream) throw new RuntimeException('Cannot open visit file.');
    }

    private function lock(int $mode): void
    {
        if (!flock($this->stream, $mode)) throw new RuntimeException('Cannot lock visit file.');
    }

    // Same write interface as the prepared SQLite insert.
    public function execute(array $row): void
    {
        $line = json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) . "\n";
        $this->lock(LOCK_EX);
        try {
            if (fseek($this->stream, 0, SEEK_END) !== 0) throw new RuntimeException('Seek failed.');
            $start = ftell($this->stream);
            if ($start === false) throw new RuntimeException('Cannot read file size.');
            if (fwrite($this->stream, $line) !== strlen($line) || !fflush($this->stream)) {
                ftruncate($this->stream, $start);
                throw new RuntimeException('Incomplete visit write.');
            }
        } finally {
            flock($this->stream, LOCK_UN);
        }
    }

    public function rows(): Generator
    {
        $this->lock(LOCK_SH);
        try {
            rewind($this->stream);
            while (($line = fgets($this->stream)) !== false) {
                yield json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            }
            if (!feof($this->stream)) throw new RuntimeException('Visit file read failed.');
        } finally {
            flock($this->stream, LOCK_UN);
        }
    }

    public function clear(): void
    {
        $this->lock(LOCK_EX);
        try {
            if (!ftruncate($this->stream, 0)) throw new RuntimeException('Cannot clear visit file.');
        } finally {
            flock($this->stream, LOCK_UN);
        }
    }
}

function openVisitStore(): PDO|VisitFile
{
    $directory = visitDataDirectory();
    $filename = $directory . '/visits.sqlite3';
    $json = $directory . '/visits.jsonl';
    $mode = getenv('ACRORED_VISIT_STORE') ?: 'auto';
    $sqlite = extension_loaded('pdo_sqlite');
    if (!in_array($mode, ['auto', 'file', 'sqlite'], true)) throw new RuntimeException('Unknown visit storage mode.');
    if ($mode === 'auto') {
        if (file_exists($filename) && file_exists($json)) throw new RuntimeException('Select the active visit store explicitly.');
        $mode = file_exists($filename) || ($sqlite && !file_exists($json)) ? 'sqlite' : 'file';
    }
    if ($mode === 'file') return new VisitFile($json);
    if (!$sqlite) throw new RuntimeException('Existing SQLite store requires pdo_sqlite.');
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

function recentVisits(): array
{
    $store = openVisitStore();
    if ($store instanceof PDO) {
        return $store->query('SELECT time, ip, domain, title FROM visits ORDER BY id DESC LIMIT 250')->fetchAll();
    }
    $recent = new SplQueue();
    foreach ($store->rows() as $row) {
        if ($recent->count() === 250) $recent->dequeue();
        $recent->enqueue($row);
    }
    return array_reverse(iterator_to_array($recent, false));
}

function visitInsert(PDO|VisitFile $database): PDOStatement|VisitFile
{
    if ($database instanceof VisitFile) return $database;
    return $database->prepare('INSERT INTO visits (time, ip, domain, title) VALUES (:time, :ip, :domain, :title)');
}

function visitStoreError(Throwable $error): never
{
    error_log('AcroRed visit store: ' . $error->getMessage());
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    exit('訪問紀錄暫時無法使用。');
}
