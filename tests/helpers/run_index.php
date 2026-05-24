<?php
// Simulate a web request to auth/login
$_GET['url'] = 'auth/login';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';

// Suppress header() calls (not available in CLI)
// We only care about fatal errors, not output
ob_start();
chdir(dirname(__DIR__) . '/public');

// Capture any fatal errors via a custom error handler
set_error_handler(function($errno, $errstr) {
    // Print to stderr so we can detect it
    fwrite(STDERR, "PHP Error [$errno]: $errstr\n");
});

try {
    require dirname(__DIR__) . '/public/index.php';
} catch (Throwable $e) {
    fwrite(STDERR, "Throwable: " . $e->getMessage() . "\n");
    exit(1);
}
ob_end_clean();
exit(0);