<?php
define('ACRORED_VISIT_ENTRY', true);
require dirname(__FILE__) . '/app/visit-mode.php';
if (VISIT_FILE_HANDLER) {
    require dirname(__FILE__) . '/app/visit-legacy.php';
    $interactive = legacyInput($_GET, 'login') === '1';
    $prompt = legacyAdmin($interactive);
    $token = $_SESSION['csrf'];
    if ($prompt === null) $rows = legacyRows(false);
} else {
    require dirname(__FILE__) . '/app/modern-visit.php';
}
if ($prompt === null) require_once dirname(__FILE__) . '/app/ip-location.php';
function visitEscape($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>訪問紀錄管理 | 瑞紅科技</title>
  <link rel="stylesheet" href="assets/css/visit.css">
</head>
<body>
  <header><a href="index.html"><img src="pic/acrored-wordmark.svg" alt="瑞紅科技 AcroRed Technologies, Inc." translate="no" width="136" height="48"></a></header>
  <?php if ($prompt !== null): ?>
  <main class="login">
    <h1>訪問紀錄管理</h1>
    <p>請使用管理員帳號登入。</p>
    <?php if ($prompt !== ''): ?><p role="alert"><?php echo visitEscape($prompt) ?></p><?php endif; ?>
    <form method="post" action="visit.php?login=1">
      <input type="hidden" name="csrf" value="<?php echo $token ?>">
      <label>帳號<input name="username" autocomplete="username" required></label>
      <label>密碼<input type="password" name="password" autocomplete="current-password" required></label>
      <button type="submit">登入</button>
    </form>
  </main>
  <?php else: ?>
  <main>
    <div class="heading">
      <h1>訪問紀錄</h1>
      <?php if ($interactive): ?>
      <form method="post" action="visit.php?login=1">
        <input type="hidden" name="csrf" value="<?php echo $token ?>">
        <button name="action" value="logout">登出</button>
      </form>
      <?php endif; ?>
    </div>
    <p>顯示最近 250 筆。CSV 下載包含所有紀錄。</p>
    <p><a href="visit.php<?php echo $interactive ? '?login=1' : '' ?>">重新整理</a> · <a href="visit_log_download.php?download=1">下載 CSV</a></p>
    <?php if (!$rows): ?>
      <p>目前沒有訪問紀錄。</p>
    <?php else: ?>
      <div class="geo-tools" hidden>
        <button type="button" id="geo-all">查詢本頁位置</button>
        <span id="geo-status" role="status"></span>
        <small>查詢時僅將公開 IP 傳送至 IP2Location。位置為估計值，不會寫入紀錄或 CSV。</small>
      </div>
      <div class="table-wrap">
        <table aria-label="訪問紀錄及 IP 地理位置">
          <thead><tr>
            <th scope="col">訪問時間</th><th scope="col">IP 位址</th>
            <th scope="col">國家</th><th scope="col">地區</th><th scope="col">城市</th>
            <th scope="col">網域名稱</th><th scope="col">網頁標題</th>
          </tr></thead>
          <tbody>
            <?php foreach ($rows as $row): ?>
              <?php $kind = ipLocationKind($row['ip']); ?>
              <tr>
                <td data-label="訪問時間"><?php echo visitEscape($row['time']) ?></td>
                <td data-label="IP 位址"><?php echo visitEscape($row['ip']) ?></td>
                <td data-label="國家" class="geo-country">
                  <?php if ($kind === 'public'): ?>
                    <button type="button" data-geo-ip="<?php echo visitEscape($row['ip']) ?>" aria-label="查詢 <?php echo visitEscape($row['ip']) ?> 的位置">查詢位置</button>
                    <span></span>
                  <?php else: ?>
                    <?php echo $kind === 'local' ? '本地網路' : '無效 IP' ?>
                  <?php endif; ?>
                </td>
                <td data-label="地區" class="geo-region">—</td>
                <td data-label="城市" class="geo-city">—</td>
                <td data-label="網域名稱"><?php echo $row['domain'] === '' ? '—' : visitEscape($row['domain']) ?></td>
                <td data-label="網頁標題"><?php echo visitEscape($row['title']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <script src="assets/js/visit-location.js" defer></script>
      <form class="clear" method="post" action="clear_logs.php">
        <input type="hidden" name="csrf" value="<?php echo visitEscape($token) ?>">
        <input type="hidden" name="return" value="visit">
        <label><input type="checkbox" name="confirm" value="1" required> 確認清除所有訪問紀錄</label>
        <button type="submit">清除紀錄</button>
      </form>
    <?php endif; ?>
  </main>
  <?php endif; ?>
</body>
</html>