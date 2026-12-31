<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/templates/site.php';

function runCheck(string ...$args): void
{
    $process = proc_open([PHP_BINARY, ...$args], [STDIN, STDOUT, STDERR], $pipes, dirname(__DIR__));
    if (!$process || proc_close($process) !== 0) {
        throw new RuntimeException("驗證失敗：{$args[0]}");
    }
}

function releaseFiles(): array
{
    $files = [
        'visit.html', 'visit.php', 'visit_log_download.php', 'clear_logs.php',
        'data_collection.php', 'ip_location.php', 'ipl.php',
        'app/visit-mode.php', 'app/visit-legacy.php', 'app/modern-visit.php', 'app/modern-clear_logs.php',
        'app/modern-data_collection.php', 'app/modern-visit_log_download.php',
        'app/ip-location.php', 'app/visit-admin.php', 'app/visit-store.php',
    ];
    foreach (siteRoutes() as $page => [, $english]) {
        if (!preg_match('/^[a-z_]+\.html$/D', $page)) {
            throw new RuntimeException("無效頁面：$page");
        }
        $files[] = $page;
        if ($english !== null) $files[] = 'en/' . $page;
    }
    $assets = file(__DIR__ . '/release-assets.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$assets) throw new RuntimeException('無法讀取發布資源清單。');
    foreach ($assets as $asset) {
        $localized = str_starts_with($asset, 'zh-hans/') ? substr($asset, 8) : '';
        if (isset(siteRoutes()[$localized]) || (str_ends_with($localized, '.svg') && in_array($localized, $assets, true))) {
            $files[] = $asset;
            continue;
        }
        if (!preg_match('~^(?:robots\.txt|sitemap\.xml|assets/css/[\w-]+\.css|assets/js/[\w-]+\.js|pic/[\w-]+\.(?:png|jpe?g|gif|svg|webp|mp4)|download/[\p{L}\p{N}_ -]+\.pdf)$~uD', $asset)) {
            throw new RuntimeException("無效資源：$asset");
        }
        $files[] = $asset;
    }
    if (count($files) !== count(array_unique($files))) throw new RuntimeException('發布清單重複。');
    return $files;
}

function inventory(string $dir): array
{
    $items = [];
    $tree = new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS);
    foreach (new RecursiveIteratorIterator($tree, RecursiveIteratorIterator::SELF_FIRST) as $file) {
        $path = $file->getPathname();
        if (is_link($path)) throw new RuntimeException("發布目錄不得包含連結：$path");
        $name = str_replace('\\', '/', substr($path, strlen($dir) + 1));
        $items[$name] = $file->isDir() ? 'dir' : hash_file('sha256', $path);
    }
    ksort($items);
    return $items;
}

$dev = dirname(__DIR__);
$output = dirname($dev) . '/release';
$public = $output . '/public_html';
$private = $output . '/private';
$history = $dev . '/.release-history';
$stage = null;
$failed = false;
try {
    if ($argc !== 1) throw new RuntimeException('用法：php dev/scripts/publish.php');
    foreach ([$output, $public, $private, $history] as $dir) {
        if (is_link($dir) || (file_exists($dir) && !is_dir($dir))) {
            throw new RuntimeException("無法安全使用目錄：$dir");
        }
    }
    runCheck('scripts/render-site.php', '--check');
    $files = releaseFiles();
    $id = date('Ymd-His') . '-' . bin2hex(random_bytes(5));
    $temp = dirname($dev) . '/.release-stage-' . $id;
    if (!mkdir($temp)) throw new RuntimeException('無法建立暫存目錄。');
    $stage = $temp;
    // First publication or migration from the old flat release swaps the whole tree.
    // Subsequent releases only replace public_html, leaving private in place.
    $split = is_dir($public) || is_dir($private);
    $release = $split ? $public : $output;
    $web = $split ? $stage : $stage . '/public_html';
    if ($split) {
        $extra = array_diff(scandir($output), ['.', '..', 'public_html', 'private']);
        if ($extra) throw new RuntimeException('請先移出 release 根目錄的額外檔案，避免誤上傳。');
    }
    foreach ($files as $name) {
        $source = $dev . '/' . $name;
        $target = $web . '/' . $name;
        if (!is_file($source) || str_replace('\\', '/', realpath($source)) !== str_replace('\\', '/', $source)) {
            throw new RuntimeException("缺少檔案或來源為連結：$name");
        }
        if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0755, true)) {
            throw new RuntimeException("無法建立目錄：$name");
        }
        if (!copy($source, $target) || hash_file('sha256', $source) !== hash_file('sha256', $target)) {
            throw new RuntimeException("複製驗證失敗：$name");
        }
    }
    // Only carry forward the local hosting settings, never data or sessions.
    $log = $public . '/log';
    $kept = [];
    if (is_link($log) || (file_exists($log) && (!is_dir($log) || !is_readable($log)))) {
        throw new RuntimeException('無法安全讀取發布版 log 目錄，保留原版本。');
    }
    foreach (['config.php', 'index.html'] as $name) {
        $source = $log . '/' . $name;
        if (!is_link($source) && !file_exists($source)) continue;
        $hash = is_file($source) && !is_link($source) && is_readable($source)
            ? hash_file('sha256', $source) : false;
        if ($hash === false || str_replace('\\', '/', realpath($source)) !== str_replace('\\', '/', $source)) {
            throw new RuntimeException("不可保留連結或無法讀取的 log/$name。");
        }
        $target = $web . '/log/' . $name;
        if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0700)) {
            throw new RuntimeException('無法建立暫存 log 目錄。');
        }
        if (!copy($source, $target) || !chmod($target, 0600) || hash_file('sha256', $target) !== $hash) {
            throw new RuntimeException("無法保留 log/$name，保留原版本。");
        }
        $kept[$name] = $hash;
    }
    runCheck('scripts/check.php', '--site', $web);
    runCheck('scripts/check-seo.php', $web);
    foreach ($kept as $name => $hash) {
        if (hash_file('sha256', "$log/$name") !== $hash) {
            throw new RuntimeException("發布期間 log/$name 已改動，請重新發布。");
        }
    }
    $backup = null;
    if (is_dir($release) && inventory($stage) === inventory($release)) {
        echo "發布內容相同，保留原目錄。\n";
    } else {
        if (is_dir($release)) {
            if (!is_dir($history) && !mkdir($history, 0700)) throw new RuntimeException('無法建立備份目錄。');
            $backup = $history . '/' . $id;
            if (!rename($release, $backup)) throw new RuntimeException('無法備份原發布目錄。');
            echo "前版備份：$backup\n";
        }
        if (!rename($stage, $release)) {
            if ($backup && !rename($backup, $release)) throw new RuntimeException("請從 $backup 還原。");
            throw new RuntimeException('無法切換發布目錄，保留原版本。');
        }
        $stage = null;
    }
    if ($kept) echo '已保留 log/ 內的 ' . implode('、', array_keys($kept)) . "，內容驗證一致。\n";
    if (!isset($kept['config.php'])) echo "尚無 log/config.php，首次啟用訪問管理請依 dev/VISIT_SETUP.md 初始化。\n";
    printf("發布驗證完成：%s，共 %d 個上傳檔案。\n", $public, count($files) + count($kept));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    $failed = true;
} finally {
    // 只清除本次建立、尚未切換成正式輸出的暫存目錄。
    if ($stage !== null) {
        $tree = new RecursiveDirectoryIterator($stage, FilesystemIterator::SKIP_DOTS);
        foreach (new RecursiveIteratorIterator($tree, RecursiveIteratorIterator::CHILD_FIRST) as $file) {
            $file->isDir() && !$file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($stage);
    }
}
exit($failed ? 1 : 0);
