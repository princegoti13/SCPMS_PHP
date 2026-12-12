<?php
declare(strict_types=1);

/* ------------------------------------------------------------------
 |  Global application configuration
 | ------------------------------------------------------------------ */

define('APP_DEBUG', true);                 // set to false on live server

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

if (session_status() === PHP_SESSION_NONE) {
    session_name('CPMSSESSID');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

date_default_timezone_set('Asia/Kolkata');

define('APP_NAME',  'Smart Career & Placement Management System');
define('APP_SHORT', 'CareerHub');

define('ROOT_PATH',   dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');

/* Auto-detect the base URL (works in any sub-folder of htdocs) */
$docRoot = str_replace('\\', '/', rtrim((string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\'));
$appRoot = str_replace('\\', '/', ROOT_PATH);
$folder  = ($docRoot !== '' && str_starts_with($appRoot, $docRoot))
    ? substr($appRoot, strlen($docRoot))
    : '';
$scheme  = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
$host    = $_SERVER['HTTP_HOST'] ?? 'localhost';

define('BASE_URL', $scheme . '://' . $host . rtrim($folder, '/') . '/');

/* Upload rules */
define('MAX_PHOTO_BYTES',  2 * 1024 * 1024);   // 2 MB
define('MAX_RESUME_BYTES', 3 * 1024 * 1024);   // 3 MB
define('PER_PAGE', 10);                        // default pagination size
