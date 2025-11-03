<?php
// public/index.php
require_once __DIR__ . '/../includes/auth.php';

// --- App error handling & logging -----------------------------------------

// where to log
$logDir  = __DIR__ . '/../data/logs';
$logFile = $logDir . '/app.log';
if (!is_dir($logDir)) { @mkdir($logDir, 0777, true); }

// never leak internals to users; log instead
ini_set('display_errors', '0');
ini_set('log_errors', '1');

function app_log(string $msg) {
    global $logFile;
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
    @file_put_contents($logFile, $line, FILE_APPEND);
}

// convert warnings/notices into exceptions (so try/catch can handle)
set_error_handler(function ($severity, $message, $file, $line) {
    // respect error_reporting level
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// handle uncaught exceptions -> 500 page
set_exception_handler(function ($e) {
    app_log('Uncaught: ' . get_class($e) . ': ' . $e->getMessage() .
            ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    require __DIR__ . '/errors/500.php';
});

// handle fatal errors after shutdown -> 500 page
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        app_log('Fatal: ' . $err['message'] . ' in ' . $err['file'] . ':' . $err['line']);
        if (!headers_sent()) http_response_code(500);
        require __DIR__ . '/errors/500.php';
    }
});

// --- Routing ---------------------------------------------------------------

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

// normalize trailing slashes for known routes
if ($path === '/mitarbeiter/') $path = '/mitarbeiter';
if ($path === '/admin/')       $path = '/admin';

try {
    switch ($path) {

        case '/':
            // You can replace this with a landing page later
            require __DIR__ . '/home.php'; // or echo "Home";
            break;

        case '/anmelden':
        case '/anmelden.php':
            require __DIR__ . '/anmelden.php';
            break;

        case '/mitarbeiter':
        case '/mitarbeiter.php':
            require_login('anmelden.php');           // redirect to login if needed
            require_role('mitarbeiter');             // only Mitarbeitende
            require __DIR__ . '/mitarbeiter.php';
            break;

        case '/admin':
        case '/admin/index.php':
            require_role('admin');                   // only admins
            require __DIR__ . '/admin/index.php';
            break;

        // add more known routes here...
        // case '/admin/fotos': require_role('admin'); require __DIR__.'/admin/fotos.php'; break;

        default:
            http_response_code(404);
            require __DIR__ . '/errors/404.php';
    }

} catch (Throwable $e) {
    // Anything thrown in route handlers will end up here
    app_log('Route error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    require __DIR__ . '/errors/500.php';
}
