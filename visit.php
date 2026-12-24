<?php

declare(strict_types=1);

require_once __DIR__ . '/app/visit-admin.php';

requireVisitAdmin();
try {
    $rows = openVisitStore()->query('SELECT time, ip, domain, title FROM visits ORDER BY id DESC LIMIT 250')->fetchAll();
} catch (Throwable $error) {
    visitStoreError($error);
}
$token = visitCsrfToken();
$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>訪問紀錄 | 瑞紅科技</title>
  <style>
    body { font-family: system-ui, sans-serif; margin: 1rem auto; max-width: 75rem; padding: 1rem; }
    .table-wrap { overflow-x: auto; }
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #d1d5db; padding: .5rem; text-align: left; }
    th { background: #eef2ff; }
    form { margin-top: 1.5rem; }
  </style>
</head>
<body>
  <main>
    <h1>訪問紀錄</h1>
    <p>顯示最近 250 筆。CSV 下載包含所有紀錄。</p>
    <p><a href="visit.php">重新整理</a> · <a href="visit_log_download.php?download=1">下載 CSV</a></p>
    <?php if (!$rows): ?>
      <p>目前沒有訪問紀錄。</p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th scope="col">訪問時間</th><th scope="col">IP 位址</th><th scope="col">網域名稱</th><th scope="col">網頁標題</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $row): ?>
              <tr><td><?= $escape($row['time']) ?></td><td><?= $escape($row['ip']) ?></td><td><?= $escape($row['domain']) ?></td><td><?= $escape($row['title']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <form method="post" action="clear_logs.php">
        <input type="hidden" name="csrf" value="<?= $escape($token) ?>">
        <input type="hidden" name="return" value="visit">
        <label><input type="checkbox" name="confirm" value="1" required> 確認清除所有訪問紀錄</label>
        <button type="submit">清除紀錄</button>
      </form>
    <?php endif; ?>
  </main>
</body>
</html>
