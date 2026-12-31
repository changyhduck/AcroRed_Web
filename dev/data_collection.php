<?php
define('ACRORED_VISIT_ENTRY', true);
require dirname(__FILE__) . '/app/visit-mode.php';
if (VISIT_FILE_HANDLER) {
    require dirname(__FILE__) . '/app/visit-legacy.php';
    legacyCollect();
} else {
    require dirname(__FILE__) . '/app/modern-data_collection.php';
}
