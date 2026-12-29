<?php
declare(strict_types=1);

$versionBase = '0.4';
$versionBuild = 0;
$versionFile = __DIR__ . '/../version.json';
if (is_file($versionFile)) {
    $versionInfo = json_decode((string) file_get_contents($versionFile), true);
    if (is_array($versionInfo)) {
        if (isset($versionInfo['base']) && (is_string($versionInfo['base']) || is_numeric($versionInfo['base']))) {
            $candidate = trim((string) $versionInfo['base']);
            if (preg_match('/^\d+\.\d+$/', $candidate)) {
                $versionBase = $candidate;
            }
        }
        if (isset($versionInfo['build']) && is_numeric($versionInfo['build']) && (int) $versionInfo['build'] >= 0) {
            $versionBuild = (int) $versionInfo['build'];
        }
    }
}
[$versionMajor, $versionFraction] = array_pad(explode('.', $versionBase, 2), 2, '0');
$versionHundredths = ((int) $versionMajor) * 100
    + (int) substr(str_pad(preg_replace('/\D/', '', $versionFraction) ?? '', 2, '0', STR_PAD_RIGHT), 0, 2)
    + $versionBuild;
$version = intdiv($versionHundredths, 100) . '.' . str_pad((string) ($versionHundredths % 100), 2, '0', STR_PAD_LEFT);

return [
    'app' => [
        'name' => (string) env('APP_NAME', 'PowerDocs'),
        'env' => (string) env('APP_ENV', 'production'),
        'debug' => filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
        'key' => (string) env('APP_KEY', ''),
        'timezone' => (string) env('APP_TIMEZONE', 'UTC'),
        'version' => $version,
        'build' => $versionBuild,
        'version_base' => $versionBase,
    ],
    'db' => [
        'host' => (string) env('DB_HOST', '127.0.0.1'),
        'port' => (int) env('DB_PORT', 3306),
        'database' => (string) env('DB_DATABASE', 'local_powerdocs'),
        'username' => (string) env('DB_USERNAME', 'root'),
        'password' => (string) env('DB_PASSWORD', ''),
    ],
    'mail' => [
        'driver' => strtolower((string) env('MAIL_DRIVER', 'log')),
        'host' => (string) env('SMTP_HOST', ''),
        'port' => (int) env('SMTP_PORT', 587),
        'username' => (string) env('SMTP_USERNAME', ''),
        'password' => (string) env('SMTP_PASSWORD', ''),
        'encryption' => strtolower((string) env('SMTP_ENCRYPTION', 'tls')),
        'verify_peer' => filter_var(env('SMTP_VERIFY_PEER', 'true'), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('SMTP_TIMEOUT', 15),
        'from_address' => (string) env('MAIL_FROM_ADDRESS', 'no-reply@powerdocs.local'),
        'from_name' => (string) env('MAIL_FROM_NAME', 'PowerDocs'),
    ],
    'auth' => [
        'verification_ttl_minutes' => 10,
        'max_verify_attempts' => 5,
        'resend_cooldown_seconds' => 60,
        'login_max_attempts' => 5,
        'login_decay_minutes' => 15,
    ],
];
