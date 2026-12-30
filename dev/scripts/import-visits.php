<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/app/visit-store.php';

if ($argc !== 2 || !is_file($argv[1])) {
    fwrite(STDERR, "Usage: php scripts/import-visits.php path/to/visit.json\n");
    exit(1);
}

try {
    $source = file_get_contents($argv[1]);
    if ($source === false) throw new RuntimeException('Unable to read the JSON file.');
    $records = json_decode($source, true, flags: JSON_THROW_ON_ERROR);
    if (!is_array($records) || !array_is_list($records)) throw new RuntimeException('Expected a JSON array of visits.');

    $database = openVisitStore();
    if ($database instanceof VisitFile) throw new RuntimeException('Legacy import requires SQLite.');
    $database->exec('CREATE TABLE IF NOT EXISTS visit_imports (source_digest TEXT PRIMARY KEY)');
    $database->beginTransaction();
    $marker = $database->prepare('INSERT OR IGNORE INTO visit_imports (source_digest) VALUES (?)');
    $marker->execute([hash('sha256', $source)]);
    if ($marker->rowCount() === 0) {
        $database->rollBack();
        fwrite(STDOUT, "This JSON file has already been imported.\n");
        exit;
    }

    $insert = visitInsert($database);
    foreach ($records as $index => $record) {
        if (!is_array($record) || !is_string($record['time'] ?? null) || !filter_var($record['ip'] ?? '', FILTER_VALIDATE_IP) ||
            !is_string($record['domain'] ?? '') || !is_string($record['title'] ?? '')) {
            throw new RuntimeException('Invalid visit row ' . ($index + 1));
        }
        $insert->execute(['time' => $record['time'], 'ip' => $record['ip'], 'domain' => $record['domain'] ?? '', 'title' => $record['title'] ?? '']);
    }
    $database->commit();
    printf("Imported %d visits.\n", count($records));
} catch (Throwable $error) {
    if (isset($database) && $database instanceof PDO && $database->inTransaction()) $database->rollBack();
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
