<?php
declare(strict_types=1);

// Only these existing pages discuss platform selection or migration.
// Keep the English homepage separate from the Chinese migration walkthrough.
function platformSearchHead(string $html, string $path): string
{
    $copy = [
        'index.html' => [
            'AcroFlex 企業虛擬化平台｜VMware 替代方案與買斷制授權｜瑞紅科技',
            '尋找 VMware 替代方案？瑞紅科技 AcroFlex 採買斷制授權，以非聚合式超融合架構（dHCI）分別擴充運算與儲存。了解平台差異、遷移服務與虛擬機器復原支援。',
            'AcroFlex,企業虛擬化平台,VMware 替代方案,買斷制授權,dHCI',
        ],
        'zh-hans/index.html' => [
            'AcroFlex 企业虚拟化平台｜VMware 替代方案与永久授权｜瑞红科技',
            '正在评估 VMware 替代方案？瑞红科技 AcroFlex 提供永久授权，采用计算与存储分离的超融合架构（dHCI），支持按需独立扩容。了解平台差异、迁移服务与虚拟机恢复支持。',
            'AcroFlex,企业虚拟化平台,VMware 替代方案,永久授权,dHCI',
        ],
        'vmware.html' => [
            'VMware 與 Hyper-V 替代方案｜AcroFlex 虛擬機器遷移｜瑞紅科技',
            '評估 VMware 或 Microsoft Hyper-V 替代方案時，可比較 AcroFlex 的買斷制授權與固定軟體保固費。試用遷移示範，了解如何直接連線並分批轉移虛擬機器，無須手動複製檔案。',
            'VMware 替代方案,Hyper-V 替代方案,VMware 遷移,Hyper-V 遷移,AcroFlex,P2V',
        ],
        'zh-hans/vmware.html' => [
            'VMware 和 Hyper-V 替代方案｜AcroFlex 虚拟机迁移｜瑞红科技',
            '寻找 VMware 或 Microsoft Hyper-V 替代品？了解 AcroFlex 的永久授权与固定软件保修费用。通过交互演示体验如何连接源主机、分批迁移虚拟机，无需手动复制文件。',
            'VMware 替代方案,Hyper-V 替代品,VMware 迁移,Hyper-V 迁移,AcroFlex,P2V',
        ],
        'en/index.html' => [
            'VMware and Hyper-V Alternative | AcroFlex by AcroRed',
            'Evaluating alternatives to VMware or Microsoft Hyper-V? Explore AcroFlex perpetual licensing, VMware migration support and independent compute and storage scaling.',
            'VMware alternative,Hyper-V alternative,VMware migration,perpetual licensing,AcroFlex',
        ],
    ];
    if (!isset($copy[$path])) return $html;

    [$title, $summary, $keywords] = $copy[$path];
    // Reuse the canonical URL and locale already rendered by the site templates.
    if (!preg_match('~<link rel="canonical" href="([^"]+)">~', $html, $canonical)
        || !preg_match('~<html lang="([^"]+)"~', $html, $language)) {
        throw new RuntimeException("Missing canonical or language: $path");
    }
    $url = $canonical[1];
    $lang = $language[1];
    $brand = ['en'=>'AcroRed', 'zh-Hant'=>'瑞紅科技', 'zh-Hans'=>'瑞红科技'][$lang];
    $root = 'https://www.acrored.com/';
    $site = ['@type'=>'WebSite', '@id'=>$root . '#website', 'url'=>$root,
        'name'=>'AcroRed', 'alternateName'=>['瑞紅科技', '瑞红科技'],
        'publisher'=>['@type'=>'Organization', '@id'=>$root . '#organization',
            'name'=>'AcroRed Technologies, Inc.', 'url'=>$root]];
    $data = ['@context'=>'https://schema.org', '@type'=>'WebPage',
        'url'=>$url, 'inLanguage'=>$lang, 'name'=>$title, 'isPartOf'=>$site,
        'about'=>['@type'=>'Thing', 'name'=>'AcroFlex']];
    if (basename($path) === 'vmware.html') {
        $data['breadcrumb'] = ['@type'=>'BreadcrumbList', 'itemListElement'=>[
            ['@type'=>'ListItem', 'position'=>1, 'name'=>$lang === 'zh-Hant' ? '首頁' : '首页',
                'item'=>substr($url, 0, -strlen('vmware.html'))],
            ['@type'=>'ListItem', 'position'=>2, 'name'=>'VMware 替代方案',
                'item'=>$url],
        ]];
    }
    $tags = ['<title>' . siteEscape($title) . '</title>'];
    foreach (['description'=>$summary, 'keywords'=>$keywords, 'og:title'=>$title,
        'og:description'=>$summary, 'og:type'=>'website', 'og:site_name'=>$brand, 'og:url'=>$url] as $key=>$text) {
        $attr = str_starts_with($key, 'og:') ? 'property' : 'name';
        $tags[] = '<meta ' . $attr . '="' . $key . '" content="' . siteEscape($text) . '">';
    }
    $tags[] = '<script type="application/ld+json">' . json_encode($data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR) . '</script>';
    $block = "  <!-- site:search -->\n  " . implode("\n  ", $tags) . "\n  <!-- /site:search -->";
    [$head, $rest] = explode('</head>', $html, 2);
    $head = preg_replace_callback('~^  <!-- site:search -->.*?<!-- /site:search -->~ms',
        static fn() => $block, $head, 1, $count);
    if ($count !== 1) throw new RuntimeException("Missing search block: $path");
    return $head . '</head>' . $rest;
}
