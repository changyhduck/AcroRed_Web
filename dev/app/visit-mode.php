<?php
// Resolve ./log beside index.html regardless of the document root or working directory.
// Only an explicit external store is eligible for the separate development/legacy backend.
if (!defined('ACRORED_VISIT_ENTRY')) exit;
define('VISIT_LOG_DIR', dirname(dirname(__FILE__)).'/log');
define('VISIT_HOSTED', (string)getenv('ACRORED_DATA_DIR') === '' ||
    is_dir(VISIT_LOG_DIR) || is_link(VISIT_LOG_DIR));
define('VISIT_FILE_HANDLER', VISIT_HOSTED || version_compare(PHP_VERSION, '8.1', '<'));
define('VISIT_GUARD', "<?php header('HTTP/1.1 404 Not Found'); exit; __halt_compiler();\n");
