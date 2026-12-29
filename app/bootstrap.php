<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once BASE_PATH . '/app/Support/helpers.php';

load_env(BASE_PATH . '/.env');

$GLOBALS['__config'] = require BASE_PATH . '/app/config.php';

date_default_timezone_set((string) config('app.timezone', 'UTC'));

error_reporting(E_ALL);
ini_set('display_errors', config('app.debug') ? '1' : '0');
ini_set('log_errors', '1');

$logDir = BASE_PATH . '/storage/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}
ini_set('error_log', $logDir . '/php-error.log');

if ((string) config('app.key') === '') {
    throw new RuntimeException('APP_KEY is missing. Copy .env.example to .env and generate a key with: php -r "echo bin2hex(random_bytes(32));"');
}

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('powerdocs_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => base_url() !== '' ? base_url() : '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self' data:; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
}

set_exception_handler(static function (Throwable $e): void {
    error_log('[PowerDocs] ' . $e);

    if (!headers_sent()) {
        http_response_code(500);
    }

    if (config('app.debug')) {
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=UTF-8');
        }
        echo '<!doctype html><meta charset="utf-8"><title>Application error</title>';
        echo '<style>body{font:14px/1.6 ui-monospace,Consolas,monospace;background:#111827;color:#e5e7eb;padding:32px}pre{white-space:pre-wrap}</style>';
        echo '<h1 style="color:#fca5a5">Application error</h1><pre>' . e((string) $e) . '</pre>';
        return;
    }

    try {
        render('errors/error', [
            'title' => 'Something went wrong',
            'code' => 500,
            'message' => 'We hit an unexpected problem while loading this page. Please try again in a moment.',
        ], 'minimal');
    } catch (Throwable $inner) {
        error_log('[PowerDocs] fallback error page failed: ' . $inner);
        echo 'Something went wrong. Please try again.';
    }
});
