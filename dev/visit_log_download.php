<?php
define('ACRORED_VISIT_ENTRY', true);
if (version_compare(PHP_VERSION, '8.1', '<')) {
    require dirname(__FILE__) . '/app/visit-legacy.php';
    legacyDownload();
} else {
    require dirname(__FILE__) . '/app/modern-visit_log_download.php';
}
