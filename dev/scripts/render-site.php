<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
require_once $root . '/templates/site.php';
$check = ($argv[1] ?? '') === '--check';
$count = 0;
$failed = false;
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
        if ($page === 'index.html') {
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

        if ($existing !== $html) {
            if ($check) {
                fwrite(STDERR, "Layout is out of date: {$path}\n");
                $failed = true;
            } elseif (file_put_contents($filename, $html) === false) {
                $failed = true;
            }
        }
        $count++;
    }
}
printf("%s shared layout for %d pages.\n", $check ? 'Checked' : 'Rendered', $count);
exit($failed ? 1 : 0);
