<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;
require_once dirname(__DIR__) . '/templates/site.php';

// 只產生站外索引檔，不寫入任何 HTML 或改動語言選單。
$write = ($argv[1] ?? '') === '--write';
$web = $write ? dirname(__DIR__) : ($argv[1] ?? dirname(__DIR__));
$base = 'https://www.acrored.com/';
$xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
    . "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:xhtml=\"http://www.w3.org/1999/xhtml\">\n";
$urls = [];
foreach (siteRoutes() as $page => [, $english]) {
    if ($page === 'coming_soon.html') continue;
    $folders = ['zh-Hant'=>'', 'zh-Hans'=>'zh-hans/'];
    if ($english !== null) $folders['en'] = 'en/';
    $variants = [];
    foreach ($folders as $lang => $folder) {
        $variants[$lang] = $base . $folder . ($page === 'index.html' ? '' : $page);
    }
    $variants['x-default'] = $variants['zh-Hant'];
    foreach ($folders as $lang => $folder) {
        $url = $variants[$lang];
        $path = $web . '/' . $folder . $page;
        $doc = new DOMDocument();
        if (!is_file($path) || !$doc->loadHTMLFile($path, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            throw new RuntimeException("找不到網頁 $path");
        }
        $xp = new DOMXPath($doc);
        $matches = static function (string $query, string $expected) use ($xp, $path): void {
            $nodes = $xp->query($query);
            if ($nodes->length !== 1 || $nodes[0]->textContent !== $expected) {
                throw new RuntimeException("$path $query 預期為 $expected");
            }
        };
        $matches('/html/@lang', $lang);
        $matches('//link[@rel="canonical"]/@href', $url);
        if (isset($urls[$url]) || $xp->query('//meta[@name="robots" and contains(@content,"noindex")]')->length) {
            throw new RuntimeException("網址重複或不應收錄 $url");
        }
        $urls[$url] = true;
        $xml .= "  <url>\n    <loc>$url</loc>\n";
        foreach ($variants as $code => $other) {
            $matches("//link[@rel='alternate' and @hreflang='$code']/@href", $other);
            $xml .= "    <xhtml:link rel=\"alternate\" hreflang=\"$code\" href=\"$other\"/>\n";
        }
        $xml .= "  </url>\n";
    }
}
$xml .= "</urlset>\n";
if (!(new DOMDocument())->loadXML($xml, LIBXML_NONET)) throw new RuntimeException('網站地圖 XML 有誤');
$robots = "User-agent: *\nAllow: /\n\nSitemap: {$base}sitemap.xml\n";
foreach (['sitemap.xml'=>$xml, 'robots.txt'=>$robots] as $name=>$contents) {
    $target = $web . '/' . $name;
    if ($write && !is_link($target)) file_put_contents($target, $contents);
    $actual = is_file($target) ? file_get_contents($target) : '';
    if (str_replace("\r\n", "\n", $actual) !== $contents) {
        throw new RuntimeException("請執行 php dev/scripts/check-seo.php --write 更新 $name");
    }
}
printf("SEO OK: %d canonical URLs, verified language pairs and robots.txt\n", count($urls));
