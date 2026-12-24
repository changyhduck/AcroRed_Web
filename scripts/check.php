<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if (!class_exists(Dom\HTMLDocument::class)) {
    fwrite(STDERR, "Project checks require PHP 8.4 or later with the DOM extension.\n");
    exit(1);
}

$root = dirname(__DIR__);
$git = proc_open(
    ['git', 'ls-files', '-z', '--cached', '--others', '--exclude-standard', '--', '*.php', '*.html'],
    [STDIN, ['pipe', 'w'], STDERR],
    $pipes,
    $root
);
if ($git === false) {
    fwrite(STDERR, "Could not start Git to list project files.\n");
    exit(1);
}

$listing = stream_get_contents($pipes[1]);
fclose($pipes[1]);
if (proc_close($git) !== 0 || $listing === false || $listing === '') {
    fwrite(STDERR, "Could not read the project file list from Git.\n");
    exit(1);
}

$phpCount = 0;
$htmlCount = 0;
$referenceCount = 0;
$failed = false;
$pageIds = [];
$fragments = [];

foreach (array_unique(explode("\0", rtrim($listing, "\0"))) as $file) {
    $filename = $root . '/' . $file;
    if (!is_file($filename)) {
        continue;
    }

    if (pathinfo($file, PATHINFO_EXTENSION) === 'php') {
        $phpCount++;
        $lint = proc_open([PHP_BINARY, '-l', $filename], [STDIN, STDOUT, STDERR], $pipes, $root);
        if ($lint === false || proc_close($lint) !== 0) {
            $failed = true;
        }
        continue;
    }

    $htmlCount++;
    $source = file_get_contents($filename);
    if ($source === false || $source === '') {
        fwrite(STDERR, "{$file}: HTML file is empty or unreadable.\n");
        $failed = true;
        continue;
    }

    $document = Dom\HTMLDocument::createFromString($source, LIBXML_NOERROR, 'UTF-8');
    $ids = [];
    foreach ($document->querySelectorAll('[id]') as $element) {
        $id = $element->getAttribute('id');
        if (isset($ids[$id])) {
            fwrite(STDERR, "{$file}: duplicate HTML ID {$id}\n");
            $failed = true;
        }
        $ids[$id] = true;
    }
    $pageIds[realpath($filename)] = $ids;
    foreach ($document->querySelectorAll('[href], [src], [poster]') as $element) {
        foreach (['href', 'src', 'poster'] as $attribute) {
            $reference = trim($element->getAttribute($attribute) ?? '');
            $url = parse_url($reference);
            if ($url === false) {
                fwrite(STDERR, "{$file}: invalid {$attribute} URL {$reference}\n");
                $failed = true;
                continue;
            }

            $path = $url['path'] ?? '';
            if (isset($url['scheme']) || isset($url['host'])) {
                continue;
            }

            $baseDirectory = str_starts_with($path, '/') ? $root : dirname($filename);
            $target = $path === '' ? $filename : $baseDirectory . '/' . ltrim(rawurldecode($path), '/');
            if ($attribute === 'href' && ($url['fragment'] ?? '') !== '') {
                if (is_dir($target)) $target .= '/index.html';
                $fragments[] = [$file, $reference, realpath($target), rawurldecode($url['fragment'])];
            }
            if ($path === '') continue;
            $referenceCount++;
            if (!is_file($target) && !is_file($target . '/index.html') && !is_file($target . '/index.php')) {
                fwrite(STDERR, "{$file}: missing local {$attribute} target {$reference}\n");
                $failed = true;
            }
        }
    }
}

foreach ($fragments as [$file, $reference, $target, $id]) {
    if (isset($pageIds[$target]) && !isset($pageIds[$target][$id])) {
        fwrite(STDERR, "{$file}: missing anchor {$reference}\n");
        $failed = true;
    }
}

printf("Checked %d PHP files, %d HTML files and %d local file references.\n", $phpCount, $htmlCount, $referenceCount);
exit($failed ? 1 : 0);
