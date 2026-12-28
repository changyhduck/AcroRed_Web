<?php
$routes = siteRoutes();
$productGroups = siteProducts();
$aboutUrl = $english ? '../about_acrored.html' : 'about_acrored.html';
$alternateUrl = $english ? '../' . $page : ('en/' . ($routes[$page][1] === null ? 'index.html' : $page));
$alternateLabel = $english ? '繁體中文' : ($routes[$page][1] === null ? 'English home' : 'English');
$item = static function (string $href, string $label, string $page): string {
    $current = $href === $page ? ' aria-current="page"' : '';
    return '<a href="' . siteEscape($href) . '"' . $current . '>' . siteEscape($label) . '</a>';
};
?>
  <header class="site-header">
    <div class="site-header-inner">
      <a class="site-brand" href="index.html" aria-label="<?= $english ? 'AcroRed Technologies, Inc. home' : '瑞紅科技首頁' ?>">
        <span class="site-brand-zh" lang="zh-Hant">瑞紅科技</span>
        <span class="site-brand-en" lang="en">AcroRed Technologies, Inc.</span>
      </a>
      <button id="nav-toggle" class="site-nav-toggle" type="button" aria-controls="site-nav" aria-expanded="false" hidden><?= $english ? 'Menu' : '選單' ?></button>
      <nav id="site-nav" class="site-nav" aria-label="<?= $english ? 'Main navigation' : '主要導覽' ?>">
        <?= $item('index.html', $routes['index.html'][(int) $english], $page) . "\n" ?>
        <?php if (!$english): ?>
        <?= $item('news.html', $routes['news.html'][0], $page) . "\n" ?>
        <?php endif; ?>
        <details class="site-nav-disclosure">
          <summary><?= $english ? 'Products' : '產品' ?></summary>
          <div class="site-nav-panel">
            <?php foreach ($productGroups as $href => $children): ?>
            <div class="site-nav-category">
              <?= $item($href, $routes[$href][(int) $english], $page) . "\n" ?>
              <?php if (!$english): ?>
              <?php foreach ($children as $id => $name): ?>
              <a class="site-nav-subitem" href="<?= siteEscape($href . '#' . $id) ?>"><?= siteEscape($name) ?></a>
              <?php endforeach; ?>
              <?php endif; ?>
            </div>
            <?php endforeach; ?>
          </div>
        </details>
        <?php if ($english): ?>
        <?= $item('get_spec.html', $routes['get_spec.html'][1], $page) . "\n" ?>
        <a href="index.html#contact">Contact</a>
        <?php else: ?>
        <details class="site-nav-disclosure">
          <summary>解決方案</summary>
          <div class="site-nav-panel">
            <?= $item('info_security.html', $routes['info_security.html'][0], $page) . "\n" ?>
          </div>
        </details>
        <?= $item('seeking_distributors.html', $routes['seeking_distributors.html'][0], $page) . "\n" ?>
        <?php endif; ?>
        <div class="nav-language-group">
          <?php if ($english): ?>
          <a href="<?= $aboutUrl ?>" hreflang="zh-Hant" aria-label="About AcroRed (Traditional Chinese)">About us</a>
          <?php else: ?>
          <?= $item($aboutUrl, $routes['about_acrored.html'][0], $page) . "\n" ?>
          <?php endif; ?>
          <details class="language-picker language-switcher">
            <summary aria-label="<?= $english ? 'Language: English' : '語言：繁體中文' ?>"><?= $english ? 'English' : '繁體中文' ?></summary>
            <ul>
              <li><span aria-current="true"><?= $english ? 'English' : '繁體中文' ?></span></li>
              <li><a href="<?= siteEscape($alternateUrl) ?>" lang="<?= $english ? 'zh-Hant' : 'en' ?>" hreflang="<?= $english ? 'zh-Hant' : 'en' ?>"><?= $alternateLabel ?></a></li>
            </ul>
          </details>
        </div>
      </nav>
    </div>
  </header>
