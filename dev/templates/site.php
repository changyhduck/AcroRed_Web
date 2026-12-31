<?php

declare(strict_types=1);

function siteRoutes(): array
{
    return [
        'index.html' => ['首頁', 'Home'],
        'news.html' => ['最新消息', null],
        'cloud_computing.html' => ['雲計算', 'Cloud computing'],
        'cloud_storage.html' => ['雲儲存', 'Cloud storage'],
        'edge_computing.html' => ['邊計算', 'Edge computing'],
        'client.html' => ['端裝置', 'Endpoint devices'],
        'backup.html' => ['資料保全', 'Data protection'],
        'vmware.html' => ['VMware 替代方案', null],
        'recovery.html' => ['勒索攻擊復原方案', null],
        'legacy.html' => ['老舊系統延壽方案', null],
        'info_security.html' => ['資安解決方案', null],
        'coming_soon.html' => ['即將推出', null],
        'seeking_distributors.html' => ['徵經銷商', null],
        'about_acrored.html' => ['關於我們', null],
        'get_spec.html' => ['索取技術資料', 'Request technical specifications'],
    ];
}

function siteProducts(): array
{
    return [
        'cloud_computing.html' => [
            'host-cloud' => '超融合主機雲', 'smart-desktop-cloud' => '超融合智慧桌面雲', 'desktop-cloud' => '超融合桌面雲',
        ],
        'cloud_storage.html' => ['iscsi' => 'iSCSI儲存器', 'nas' => 'NAS儲存器', 'airgap' => '避風港儲存器'],
        'edge_computing.html' => [
            'smart-office-workstation' => '智慧文書工作站', 'smart-graphics-workstation' => '智慧3D繪圖工作站', 'smart-industrial-workstation' => '智慧工控工作站',
        ],
        'client.html' => [
            'acroviewer' => '虛擬桌面連線軟體(免費)', 'office-thin-client' => '文書型精簡型電腦',
            'professional-thin-client' => '3D繪圖型精簡型電腦', 'industrial-thin-client' => '工控型精簡型電腦',
        ],
        'backup.html' => ['snapshot' => '快照和排程快照', 'backup' => '備份和排程備份'],
    ];
}

function siteEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function siteLocaleTags(string $page, bool $english, bool $simplified = false): string
{
    $suffix = $page === 'index.html' ? '' : $page;
    $zh = 'https://www.acrored.com/' . $suffix;
    $en = 'https://www.acrored.com/en/' . $suffix;
    $hans = 'https://www.acrored.com/zh-hans/' . $suffix;
    $canonical = $simplified ? $hans : ($english ? $en : $zh);
    $alternate = siteRoutes()[$page][1] === null ? '' :
        "\n  <link rel=\"alternate\" hreflang=\"en\" href=\"$en\">";
    return <<<HTML
      <link rel="canonical" href="$canonical">
      <link rel="alternate" hreflang="zh-Hant" href="$zh">
      <link rel="alternate" hreflang="zh-Hans" href="$hans">$alternate
      <link rel="alternate" hreflang="x-default" href="$zh">
    HTML;
}

function renderSitePartial(string $partial, string $page, bool $english): string
{
    ob_start();
    require __DIR__ . '/' . $partial . '.php';
    return rtrim(ob_get_clean());
}

function languagePicker(string $page, string $locale): string
{
    $labels = ['zh-Hant' => '繁體中文', 'zh-Hans' => '简体中文'];
    $prefix = $locale === 'zh-Hant' ? '' : '../';
    $summary = $labels[$locale] ?? 'English';
    $items = '';
    foreach ($labels as $lang => $label) {
        $href = $prefix . ($lang === 'zh-Hans' ? 'zh-hans/' : '') . siteEscape($page);
        $item = $lang === $locale
            ? '<span lang="' . $lang . '" aria-current="true">' . $label . '</span>'
            : '<a href="' . $href . '" lang="' . $lang . '" hreflang="' . $lang . '">' . $label . '</a>';
        $items .= "\n              <li>" . $item . '</li>';
    }
    return <<<HTML
    <details class="language-picker">
                <summary>$summary</summary>
                <ul>$items
                </ul>
              </details>
    HTML;
}
