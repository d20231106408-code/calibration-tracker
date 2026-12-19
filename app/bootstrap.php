<?php
/**
 * Bootstrap: configuration, autoloading, session and security headers.
 * Loaded once by index.php before any request is handled.
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

$GLOBALS['__config'] = require BASE_PATH . '/config/config.php';

date_default_timezone_set($GLOBALS['__config']['app']['timezone'] ?? 'UTC');

// PSR-4 style autoloader: App\Foo\Bar -> app/Foo/Bar.php
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = BASE_PATH . '/app/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH . '/app/helpers.php';

// Error display
if (config('app.debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

// Hardened session cookie
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_name('CALTRACKSESSID');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => base_path() === '' ? '/' : base_path() . '/',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_start();

// Security headers. Pages are never cached, so "Back" after logout
// cannot show a protected page from the browser cache.
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
