<?php
define('ACRORED_VISIT_ENTRY', true);
require dirname(__FILE__) . '/app/visit-mode.php';
if (VISIT_FILE_HANDLER) {
    require dirname(__FILE__) . '/app/visit-legacy.php';
    legacyDownload();
} else {
    require dirname(__FILE__) . '/app/modern-visit_log_download.php';
}
