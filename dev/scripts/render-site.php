<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
require_once $root . '/templates/site.php';
$check = ($argv[1] ?? '') === '--check';
require_once __DIR__ . '/simplified.php';
require_once $root . '/templates/platform-search.php';
$manifest = array_fill_keys(file(__DIR__ . '/release-assets.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), true);
$count = 0;
$failed = false;
$save = static function (string $path, string $contents) use ($root, $check, &$failed): void {
    $file = $root . '/' . $path;
    if (is_file($file) && file_get_contents($file) === $contents) return;
    if ($check) {
        fwrite(STDERR, "Layout is out of date: {$path}\n");
        $failed = true;
        return;
    }
    if (!is_dir(dirname($file))) mkdir(dirname($file), 0755, true);
    if (file_put_contents($file, $contents) === false) $failed = true;
};
foreach ($manifest as $asset => $_) {
    // All locales share the original brand artwork.
    if ($asset === 'pic/acrored-wordmark.svg') continue;
    if (!preg_match('~^pic/[\w-]+\.svg$~D', $asset)) continue;
    $source = file_get_contents($root . '/' . $asset);
    if (!preg_match('/\p{Han}/u', $source)) continue;
    if (!isset($manifest['zh-hans/' . $asset])) throw new RuntimeException("Missing simplified asset: $asset");
    $save('zh-hans/' . $asset, simplifiedText($source));
}
foreach (siteRoutes() as $page => [, $translation]) {
    foreach ($translation === null ? [false] : [false, true] as $english) {
        $path = ($english ? 'en/' : '') . $page;
        $filename = $root . '/' . $path;
        $existing = is_file($filename) ? file_get_contents($filename) : '';
        if ($english && $page !== 'index.html') {
            ob_start();
            require $root . '/templates/english.php';
            $html = ob_get_clean();
        } else {
            $html = $existing;
        }
        $prefix = $english ? '../' : '';
        $assets = [siteLocaleTags($page, $english),
            '  <link rel="stylesheet" href="' . $prefix . 'assets/css/navigation.css">',
            '  <link rel="stylesheet" href="' . $prefix . 'assets/css/languages.css">',
            '  <link rel="stylesheet" href="' . $prefix . 'assets/css/site-theme.css">',
            '  <script src="' . $prefix . 'assets/js/visit-tracking.js" defer></script>',
            '  <script src="' . $prefix . 'assets/js/navigation.js" defer></script>',
        ];
        if (str_contains($html, 'data-subject-template=')) {
            $assets[] = '  <script type="module" src="' . $prefix . 'assets/js/inquiry.js"></script>';
        }
        if (in_array($page, ['index.html', 'vmware.html'], true)) {
            $assets[] = '  <link rel="stylesheet" href="' . $prefix . 'assets/css/architecture.css">';
            $assets[] = '  <script src="' . $prefix . 'assets/js/architecture.js" defer></script>';
            $html = preg_replace_callback('~^        <!-- site:architecture -->\R.*?^        <!-- /site:architecture -->~ms',
                static fn (): string => "        <!-- site:architecture -->\n" . renderSitePartial('architecture', $page, $english) . "\n        <!-- /site:architecture -->",
                $html, 1, $architectureCount);
            if ($architectureCount !== 1) {
                fwrite(STDERR, "Missing architecture section: {$path}\n");
                $failed = true;
                continue;
            }
        }

        $html = preg_replace('~(?ms)^  <!-- site:assets -->\R.*?^  <!-- /site:assets -->\R~', '', $html);
        $html = preg_replace('~(?m)^[ \t]*(?:<link rel="(?:canonical|alternate)"[^>]*>|<(?:link|script) [^\n>]*(?:languages\.(?:js|css)|visit-tracking\.js)[^\n>]*>(?:</script>)?)\R~', '', $html);
        $block = "  <!-- site:assets -->\n" . implode("\n", array_filter($assets)) . "\n  <!-- /site:assets -->\n";
        $html = preg_replace_callback('~^</head>~m', static fn (): string => $block . '</head>', $html, 1, $headCount);
        $html = preg_replace_callback('~<body class="([^"]*)">~', static function (array $match): string {
            $classes = explode(' ', $match[1]);
            return '<body class="' . (in_array('site-theme', $classes, true) ? $match[1] : 'site-theme ' . $match[1]) . '">';
        }, $html, 1, $bodyCount);
        $html = preg_replace_callback('~^  <header\b.*?</header>~ms', static fn (): string => renderSitePartial('header', $page, $english), $html, 1, $headerCount);
        $html = preg_replace_callback('~^  <footer\b.*?</footer>~ms', static fn (): string => renderSitePartial('footer', $page, $english), $html, 1, $footerCount);
        if ($headCount !== 1 || $bodyCount !== 1 || $headerCount !== 1 || $footerCount !== 1) {
            fwrite(STDERR, "Incomplete page layout: {$path}\n");
            $failed = true;
            continue;
        }

        $save($path, platformSearchHead($html, $path));
        if (!$english) {
            $localized = 'zh-hans/' . $page;
            if (!isset($manifest[$localized])) throw new RuntimeException("Missing simplified page: $page");
            $save($localized, platformSearchHead(simplifiedPage($html, $page, $manifest), $localized));
            $count++;
        }
        $count++;
    }
}
printf("%s shared layout for %d pages.\n", $check ? 'Checked' : 'Rendered', $count);
exit($failed ? 1 : 0);
