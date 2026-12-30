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
if ($argc === 3 && $argv[1] === '--site' && is_dir($argv[2])) {
    $root = realpath($argv[2]);
    $files = [];
    $tree = new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS);
    foreach (new RecursiveIteratorIterator($tree) as $item) {
        if (in_array($item->getExtension(), ['php', 'html'], true)) {
            $files[] = substr($item->getPathname(), strlen($root) + 1);
        }
    }
    if (!is_file($root . '/index.html')) exit(1);
} elseif ($argc === 1) {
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
    $files = array_unique(explode("\0", rtrim($listing, "\0")));
} else {
    fwrite(STDERR, "Usage: php scripts/check.php [--site directory]\n");
    exit(1);
}

$phpCount = 0;
$htmlCount = 0;
$referenceCount = 0;
$failed = false;
$pageIds = [];
$fragments = [];

foreach ($files as $file) {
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
    foreach ($document->querySelectorAll('[href], [src], [poster], [data-src]') as $element) {
        foreach (['href', 'src', 'poster', 'data-src'] as $attribute) {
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
            if (str_ends_with($target, '.mp4') && !is_file(substr($target, 0, -4) . '.png')) {
                fwrite(STDERR, "{$file}: missing video poster {$reference}\n");
                $failed = true;
            }
            $referenceCount++;
            if (!is_file($target) && !is_file($target . '/index.html') && !is_file($target . '/index.php')) {
                fwrite(STDERR, "{$file}: missing local {$attribute} target {$reference}\n");
                $failed = true;
            }
        }
    }
}

foreach (glob($root . '/assets/css/*.css') as $css) {
    preg_match_all('~url\(\s*["\']?([^"\')]+)~i', file_get_contents($css), $urls);
    foreach ($urls[1] as $url) {
        if (preg_match('~^(?:[a-z]+:|//|#)~i', $url)) continue;
        $base = str_starts_with($url, '/') ? $root : dirname($css);
        $path = rawurldecode(parse_url($url, PHP_URL_PATH));
        $referenceCount++;
        if (!is_file($base . '/' . ltrim($path, '/'))) {
            fwrite(STDERR, "{$css}: missing CSS resource {$url}\n");
            $failed = true;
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
