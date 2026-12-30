<?php

declare(strict_types=1);

// OpenCC t2s dictionaries. strtr uses the longest matching phrase first.
function simplifiedText(string $source): string
{
    static $map = null;
    static $terms = null;
    if ($map === null) {
        $terms = require __DIR__ . '/mainland-terms.php';
        $map = [];
        foreach (['TSCharacters', 'TSPhrases'] as $table) {
            foreach (file(__DIR__ . "/opencc/$table.txt", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                [$from, $choices] = explode("\t", $line, 2);
                $map[$from] = explode(' ', $choices)[0];
            }
        }
    }
    return strtr(strtr($source, $map), $terms);
}

function simplifiedPage(string $html, string $page, array $assets): string
{
    // Skip non-translatable links and filenames, but still rebase their URLs below.
    $html = preg_replace_callback('~(?:<a\b[^>]*\btranslate="no"[^>]*>.*?</a>|\b(?:href|src|poster|id)="[^"]*")(*SKIP)(*F)|\p{Han}[^<>"\r\n]*~us',
        static fn ($match) => simplifiedText($match[0]), $html);
    $html = preg_replace_callback('~\b(href|src|poster)="((?:assets|pic|download)/[^"]+)"~',
        static function ($match) use ($assets) {
            $prefix = isset($assets['zh-hans/' . $match[2]]) ? '' : '../';
            return $match[1] . '="' . $prefix . $match[2] . '"';
        }, $html);
    $html = preg_replace('/^[ \t]+$/m', '', $html);
    return strtr($html, [
        'aria-label="瑞紅科技首頁"' => 'aria-label="瑞紅科技首页"',
        ' lang="zh-Hant"' => ' lang="zh-Hans"',
        siteLocaleTags($page, false) => siteLocaleTags($page, false, true),
        simplifiedText(languagePicker($page, 'zh-Hant')) => languagePicker($page, 'zh-Hans'),
        '下载产品简介（PDF）' => '下载产品简介（繁体中文 PDF）',
    ]);
}
