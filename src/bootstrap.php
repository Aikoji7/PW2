<?php
// Included at the top of every page.
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/app.log');

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/validation.php';
require __DIR__ . '/data.php';

set_exception_handler(function (Throwable $error): void {
    error_log((string) $error);
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="en"><meta charset="UTF-8"><title>Error</title>'
        . '<h1>Something went wrong</h1><p>Please try again. <a href="index.php">Back to home</a></p></html>';
});

date_default_timezone_set(config()['timezone']);

header("Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']),
]);
ini_set('session.use_strict_mode', '1');
session_start();
