<?php
/**
 * Faiq Imran Portfolio — Site configuration.
 *
 * EDIT the database credentials below after importing install.sql.
 * Nothing in this file may output anything before the opening tag.
 */

declare(strict_types=1);

// -----------------------------------------------------------------
// Errors — never show PHP errors to visitors; log them instead.
// -----------------------------------------------------------------
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// -----------------------------------------------------------------
// Database — environment first, constants as fallback
// (cPanel shared hosting).
// -----------------------------------------------------------------
$dbHost = 'localhost';
$dbPort = 3306;
$dbName = 'faiq_portfolio';
$dbUser = '';
$dbPass = '';

$dbUrl = getenv('DATABASE_URL');

if ($dbUrl !== false && $dbUrl !== '') {
    $parts = parse_url($dbUrl);

    if (is_array($parts)) {
        $dbHost = $parts['host'] ?? $dbHost;
        $dbPort = isset($parts['port']) ? (int) $parts['port'] : $dbPort;
        $dbName = isset($parts['path']) ? ltrim($parts['path'], '/') : $dbName;
        $dbUser = $parts['user'] ?? $dbUser;
        $dbPass = $parts['pass'] ?? $dbPass;
    }
} else {
    $env = static function (string $name, $fallback) {
        $v = getenv($name);

        return ($v === false || $v === '') ? $fallback : $v;
    };

    $dbHost = (string) $env('MYSQLHOST', $dbHost);
    $dbPort = (int) $env('MYSQLPORT', $dbPort);
    $dbName = (string) $env('MYSQLDATABASE', $dbName);
    $dbUser = (string) $env('MYSQLUSER', $dbUser);
    $dbPass = (string) $env('MYSQLPASSWORD', $dbPass);
}

define('DB_HOST', $dbHost);
define('DB_PORT', $dbPort);
define('DB_NAME', $dbName);
define('DB_USER', $dbUser);
define('DB_PASS', $dbPass);

// -----------------------------------------------------------------
// Site URL — env first; otherwise build from the current request
// so the site works on any host without a code change.
// -----------------------------------------------------------------
$siteUrl = getenv('SITE_URL');

if (($siteUrl === false || $siteUrl === '') && getenv('RAILWAY_PUBLIC_DOMAIN') !== false && getenv('RAILWAY_PUBLIC_DOMAIN') !== '') {
    $siteUrl = 'https://' . getenv('RAILWAY_PUBLIC_DOMAIN');
}

if ($siteUrl === false || $siteUrl === '') {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $siteUrl = $scheme . '://' . $host;
}

define('SITE_URL', rtrim((string) $siteUrl, '/'));
define('TIMEZONE', 'Asia/Karachi');

date_default_timezone_set(TIMEZONE);

// Absolute filesystem path to this website root.
define('BASE_PATH', __DIR__ . '/..');

// Uploads live under the site root so they are web-reachable by
// relative path (e.g. uploads/projects/abc123.jpg).
define('UPLOAD_DIR', BASE_PATH . '/uploads');
define('UPLOAD_URL', '/uploads');

// -----------------------------------------------------------------
// Sessions — HttpOnly always; Secure only when served over HTTPS;
// SameSite=Lax so top-level navigation keeps the session.
// -----------------------------------------------------------------
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'domain'   => '',
    'secure'   => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);

// Sessions stay alive for 2 hours (default is only 24 minutes), so a
// form filled slowly does not lose its security token before submit.
// (A site redeploy still clears sessions — the 403 page then tells
// the visitor plainly to reload the form and try again.)
ini_set('session.gc_maxlifetime', '7200');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
