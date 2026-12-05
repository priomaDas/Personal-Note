
<?php

// ========================================
// ERROR REPORTING
// ========================================

// Report all PHP errors internally
error_reporting(E_ALL);

// Do not display technical errors to users
ini_set('display_errors', '0');

// Enable error logging
ini_set('log_errors', '1');

// Save errors in project logs folder
ini_set(
    'error_log',
    __DIR__ . '/../logs/php-error.log'
);

?>
