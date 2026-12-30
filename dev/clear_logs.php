<?php
define('ACRORED_VISIT_ENTRY', true);
if (version_compare(PHP_VERSION, '8.1', '<')) {
    require dirname(__FILE__) . '/app/visit-legacy.php';
    legacyClear();
} else {
    require dirname(__FILE__) . '/app/modern-clear_logs.php';
}
