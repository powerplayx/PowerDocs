<?php
declare(strict_types=1);

use App\Core\Database;

function load_env(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $pos));
        $value = trim(substr($line, $pos + 1));
        if ($key === '') {
            continue;
        }
        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }
        if (array_key_exists($key, $_ENV) || getenv($key) !== false) {
            continue;
        }
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
        putenv($key . '=' . $value);
    }
}

function env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }
    return $value;
}

function config(string $key, mixed $default = null): mixed
{
    $config = $GLOBALS['__config'] ?? [];
    foreach (explode('.', $key) as $segment) {
        if (!is_array($config) || !array_key_exists($segment, $config)) {
            return $default;
        }
        $config = $config[$segment];
    }
    return $config;
}

function app_version(): string
{
    return (string) config('app.version', '0.00');
}

function app_build(): int
{
    return (int) config('app.build', 0);
}

function db(): PDO
{
    return Database::connection();
}

function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        // On Windows, dirname('/index.php') returns a backslash, so normalize again.
        $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
        $base = ($dir === '.' || $dir === '') ? '' : $dir;
    }
    return $base;
}

function url(string $path = '', array $query = []): string
{
    $path = '/' . ltrim($path, '/');
    if ($path === '/') {
        $path = '';
    }
    $result = base_url() . $path;
    if ($result === '') {
        $result = '/';
    }
    if ($query !== []) {
        $result .= '?' . http_build_query($query);
    }
    return $result;
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = BASE_PATH . '/public/' . $path;
    $version = is_file($file) ? (string) filemtime($file) : '1';
    return url('/' . $path) . '?v=' . $version;
}

function absolute_url(string $path = '', array $query = []): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $host)) {
        $host = 'localhost';
    }
    return ($https ? 'https' : 'http') . '://' . $host . url($path, $query);
}

function current_route(): string
{
    $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $path = is_string($path) ? rawurldecode($path) : '/';
    $base = base_url();
    if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
        $path = substr($path, strlen($base));
    }
    if (str_starts_with($path, '/index.php')) {
        $path = substr($path, strlen('/index.php'));
    }
    $path = '/' . trim($path, '/');
    return $path === '//' ? '/' : $path;
}

function current_relative_uri(): string
{
    $route = current_route();
    $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
    return $route . ($query !== '' ? '?' . $query : '');
}

function redirect(string $path, int $status = 302): never
{
    $isAbsolute = (bool) preg_match('#^https?://#i', $path);
    $target = $isAbsolute ? $path : url($path);
    header('Location: ' . $target, true, $status);
    exit;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function today(): string
{
    return date('Y-m-d');
}

function add_days(string $date, int $days): string
{
    return (new DateTimeImmutable($date))->modify(($days >= 0 ? '+' : '') . $days . ' days')->format('Y-m-d');
}

function is_post(): bool
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/* --------------------------------------------------------------------------
 * Language and theme preferences
 * ----------------------------------------------------------------------- */

function locale(): string
{
    static $locale = null;
    if ($locale === null) {
        $value = strtolower((string) ($_COOKIE['powerdocs_lang'] ?? ''));
        $locale = in_array($value, ['en', 'th'], true) ? $value : 'en';
    }
    return $locale;
}

function theme(): string
{
    static $theme = null;
    if ($theme === null) {
        $value = strtolower((string) ($_COOKIE['powerdocs_theme'] ?? ''));
        $theme = in_array($value, ['light', 'dark'], true) ? $value : 'light';
    }
    return $theme;
}

/**
 * Translate an English source string into the active locale.
 * Missing Thai entries fall back to the English source text.
 *
 * @param array<string, string|int|float> $replace Values for :placeholder tokens.
 */
function t(string $key, array $replace = []): string
{
    $table = &$GLOBALS['__translations'];
    if ($table === null) {
        $table = [];
        if (locale() === 'th') {
            $file = BASE_PATH . '/app/lang/th.php';
            if (is_file($file)) {
                $loaded = require $file;
                if (is_array($loaded)) {
                    $table = $loaded;
                }
            }
        }
    }

    $line = isset($table[$key]) && is_string($table[$key]) ? $table[$key] : $key;
    foreach ($replace as $name => $value) {
        $line = str_replace(':' . ltrim((string) $name, ':'), (string) $value, $line);
    }
    return $line;
}

function tn(string $singular, string $plural, int $count, array $replace = []): string
{
    return t($count === 1 ? $singular : $plural, array_merge(['count' => $count], $replace));
}

function localized_month(int $month, bool $short = true): string
{
    if (locale() === 'th') {
        $shortMonths = [1 => 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        $fullMonths = [1 => 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
        return $short ? $shortMonths[$month] : $fullMonths[$month];
    }
    $timestamp = mktime(0, 0, 0, max(1, min(12, $month)), 1, 2024);
    return date($short ? 'M' : 'F', $timestamp === false ? time() : $timestamp);
}

function localized_date_year(DateTimeImmutable $date): int
{
    $year = (int) $date->format('Y');
    return locale() === 'th' ? $year + 543 : $year;
}

/* --------------------------------------------------------------------------
 * Session, flash messages, validation state and views
 * ----------------------------------------------------------------------- */

function flash(string $type, string $message): void
{
    $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
}

function pull_flashes(): array
{
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return is_array($flashes) ? $flashes : [];
}

function flash_errors(array $errors, array $old = []): void
{
    unset($old['_token']);
    foreach (array_keys($old) as $key) {
        if (stripos((string) $key, 'password') !== false) {
            unset($old[$key]);
        }
    }
    $_SESSION['_errors'] = $errors;
    $_SESSION['_old'] = $old;
}

function view_errors(): array
{
    return $GLOBALS['__view_errors'] ?? [];
}

function field_error(string $key): ?string
{
    $errors = $GLOBALS['__view_errors'] ?? [];
    return isset($errors[$key]) ? (string) $errors[$key] : null;
}

function has_error(string $key): bool
{
    return field_error($key) !== null;
}

function old(string $key, mixed $default = ''): mixed
{
    $old = $GLOBALS['__view_old'] ?? [];
    if (array_key_exists($key, $old)) {
        return $old[$key];
    }
    return $default;
}

function render(string $view, array $data = [], string $layout = 'app'): void
{
    $viewFile = BASE_PATH . '/app/Views/' . str_replace('.', '/', $view) . '.php';
    if (!is_file($viewFile)) {
        throw new RuntimeException('View not found: ' . $view);
    }

    $errors = $_SESSION['_errors'] ?? [];
    $old = $_SESSION['_old'] ?? [];
    unset($_SESSION['_errors'], $_SESSION['_old']);
    $GLOBALS['__view_errors'] = is_array($errors) ? $errors : [];
    $GLOBALS['__view_old'] = is_array($old) ? $old : [];

    extract($data, EXTR_SKIP);

    ob_start();
    require $viewFile;
    $content = (string) ob_get_clean();

    $flashes = pull_flashes();
    $title = $data['title'] ?? (string) config('app.name', 'PowerDocs');
    $layoutFile = BASE_PATH . '/app/Views/layouts/' . $layout . '.php';
    if (!is_file($layoutFile)) {
        throw new RuntimeException('Layout not found: ' . $layout);
    }

    ob_start();
    require $layoutFile;
    echo (string) ob_get_clean();

    unset($GLOBALS['__view_errors'], $GLOBALS['__view_old']);
}

function partial(string $view, array $data = []): void
{
    $file = BASE_PATH . '/app/Views/' . str_replace('.', '/', $view) . '.php';
    if (!is_file($file)) {
        throw new RuntimeException('Partial not found: ' . $view);
    }
    extract($data, EXTR_SKIP);
    require $file;
}

function render_email(string $view, array $data = []): string
{
    $file = BASE_PATH . '/app/Views/' . str_replace('.', '/', $view) . '.php';
    if (!is_file($file)) {
        throw new RuntimeException('Email view not found: ' . $view);
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require $file;
    return (string) ob_get_clean();
}

function abort(int $status, string $message = ''): never
{
    // Apache maps non-standard codes passed through http_response_code() (such as
    // 419) to 500. A raw status line keeps the Session expired response a true 419.
    if ($status === 419) {
        header('HTTP/1.1 419 Session Expired');
    } else {
        http_response_code($status);
    }
    $defaults = [
        403 => 'You do not have permission to open this page.',
        404 => 'We could not find the page you were looking for.',
        405 => 'That action is not allowed on this address.',
        419 => 'Your session has expired. Please go back, refresh the page and try again.',
    ];
    $titles = [
        403 => 'Access denied',
        404 => 'Page not found',
        405 => 'Method not allowed',
        419 => 'Session expired',
    ];
    $message = $message !== '' ? $message : ($defaults[$status] ?? 'Something went wrong.');
    render('errors/error', [
        'title' => $titles[$status] ?? 'Something went wrong',
        'code' => $status,
        'message' => $message,
    ], 'minimal');
    exit;
}

/* --------------------------------------------------------------------------
 * CSRF protection
 * ----------------------------------------------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = (string) ($_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected = (string) ($_SESSION['_csrf'] ?? '');
    if ($expected === '' || $token === '' || !hash_equals($expected, $token)) {
        abort(419);
    }
}

/* --------------------------------------------------------------------------
 * Authentication and tenancy helpers
 * ----------------------------------------------------------------------- */

function auth_user(): ?array
{
    static $loaded = false;
    static $user = null;

    if ($loaded) {
        return $user;
    }
    $loaded = true;

    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $id]);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['user_id'], $_SESSION['current_company_id']);
        return null;
    }
    $user = $row;
    return $user;
}

function auth_id(): ?int
{
    $user = auth_user();
    return $user ? (int) $user['id'] : null;
}

function require_auth(): void
{
    if (auth_user() !== null) {
        return;
    }
    if (!is_post()) {
        $_SESSION['intended_url'] = current_relative_uri();
    }
    flash('info', t('Please sign in to continue.'));
    redirect('/login');
}

function require_guest(): void
{
    if (auth_user() !== null) {
        redirect('/dashboard');
    }
}

function user_companies(): array
{
    $user = auth_user();
    if (!$user) {
        return [];
    }
    $stmt = db()->prepare(
        'SELECT c.*, cm.role
         FROM companies c
         INNER JOIN company_members cm ON cm.company_id = c.id
         WHERE cm.user_id = ?
         ORDER BY c.name ASC, c.id ASC'
    );
    $stmt->execute([(int) $user['id']]);
    return $stmt->fetchAll();
}

function current_company(): ?array
{
    static $resolved = false;
    static $company = null;

    if ($resolved) {
        return $company;
    }
    $resolved = true;

    $companies = user_companies();
    if ($companies === []) {
        return null;
    }

    $byId = [];
    foreach ($companies as $row) {
        $byId[(int) $row['id']] = $row;
    }
    $selectedId = (int) ($_SESSION['current_company_id'] ?? 0);
    $selected = $byId[$selectedId] ?? $companies[0];
    $_SESSION['current_company_id'] = (int) $selected['id'];
    $company = $selected;
    return $company;
}

function require_company(): array
{
    require_auth();
    $company = current_company();
    if ($company === null) {
        if (is_platform_admin()) {
            redirect('/admin/documents');
        }
        flash('info', t('Create your first company workspace to get started.'));
        redirect('/companies/create');
    }
    return $company;
}

function can_manage_company(): bool
{
    $company = current_company();
    return $company !== null && in_array((string) $company['role'], ['owner', 'admin'], true);
}

function is_company_owner(): bool
{
    $company = current_company();
    return $company !== null && (string) $company['role'] === 'owner';
}

function company_role_labels(): array
{
    return [
        'owner' => t('Company Registered'),
        'admin' => t('Administrator'),
        'officer' => t('Officer'),
        'viewer' => t('Read-only user'),
    ];
}

function role_label(?string $role): string
{
    $labels = company_role_labels();
    return $labels[(string) $role] ?? ucfirst(str_replace('_', ' ', (string) $role));
}

function company_role(): string
{
    $company = current_company();
    return $company ? (string) $company['role'] : '';
}

/**
 * Owners, Administrators and Officers can create and change company records.
 * Read-only users can view the same workspace but cannot write to it.
 */
function can_write_company(): bool
{
    return in_array(company_role(), ['owner', 'admin', 'officer'], true);
}

function require_company_writer(): array
{
    $company = require_company();
    if (!can_write_company()) {
        abort(403, 'Your Read-only user role can view this company but cannot create or change documents, customers or settings.');
    }
    return $company;
}

function require_company_manager(): array
{
    $company = require_company();
    if (!can_manage_company()) {
        abort(403, 'Only the Company Registered account and Administrators can change company settings and branding.');
    }
    return $company;
}

/**
 * A Platform Administrator is a system-level, read-only role that can inspect
 * documents across every company. It is granted only in the database (users.is_admin = 1).
 */
function is_platform_admin(): bool
{
    $user = auth_user();
    return $user !== null && (int) ($user['is_admin'] ?? 0) === 1;
}

function require_platform_admin(): void
{
    require_auth();
    if (!is_platform_admin()) {
        abort(403, 'This area is only available to Platform Administrators.');
    }
}

/* --------------------------------------------------------------------------
 * Formatting, icons and document labels
 * ----------------------------------------------------------------------- */

function currency_symbol(string $code): string
{
    $symbols = [
        'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'THB' => '฿', 'LAK' => '₭',
        'JPY' => '¥', 'CNY' => '¥', 'AUD' => 'A$', 'CAD' => 'C$', 'SGD' => 'S$',
        'INR' => '₹', 'MYR' => 'RM', 'IDR' => 'Rp', 'PHP' => '₱', 'VND' => '₫',
        'AED' => 'AED ', 'SAR' => 'SAR ', 'CHF' => 'CHF ', 'NZD' => 'NZ$', 'HKD' => 'HK$',
        'KRW' => '₩', 'TWD' => 'NT$', 'ZAR' => 'R', 'BRL' => 'R$',
    ];
    return $symbols[strtoupper($code)] ?? strtoupper($code) . ' ';
}

function supported_currencies(): array
{
    return [
        'USD' => 'US Dollar (USD)', 'EUR' => 'Euro (EUR)', 'GBP' => 'British Pound (GBP)',
        'THB' => 'Thai Baht (THB)', 'LAK' => 'Lao Kip (LAK)', 'JPY' => 'Japanese Yen (JPY)',
        'CNY' => 'Chinese Yuan (CNY)', 'AUD' => 'Australian Dollar (AUD)', 'CAD' => 'Canadian Dollar (CAD)',
        'SGD' => 'Singapore Dollar (SGD)', 'INR' => 'Indian Rupee (INR)', 'MYR' => 'Malaysian Ringgit (MYR)',
        'IDR' => 'Indonesian Rupiah (IDR)', 'PHP' => 'Philippine Peso (PHP)', 'VND' => 'Vietnamese Dong (VND)',
        'AED' => 'UAE Dirham (AED)', 'SAR' => 'Saudi Riyal (SAR)', 'CHF' => 'Swiss Franc (CHF)',
        'NZD' => 'New Zealand Dollar (NZD)', 'HKD' => 'Hong Kong Dollar (HKD)', 'KRW' => 'South Korean Won (KRW)',
        'TWD' => 'New Taiwan Dollar (TWD)', 'ZAR' => 'South African Rand (ZAR)', 'BRL' => 'Brazilian Real (BRL)',
    ];
}

function money(float|int|string|null $amount, string $currency = 'USD'): string
{
    return currency_symbol($currency) . number_format((float) $amount, 2, '.', ',');
}

function money_compact(float|int|string|null $amount, string $currency = 'USD'): string
{
    $value = (float) $amount;
    $abs = abs($value);
    $symbol = currency_symbol($currency);
    if ($abs >= 1000000) {
        return $symbol . number_format($value / 1000000, ($abs >= 10000000 ? 0 : 1)) . 'M';
    }
    if ($abs >= 1000) {
        return $symbol . number_format($value / 1000, ($abs >= 100000 ? 0 : 1)) . 'K';
    }
    return $symbol . number_format($value, ($abs === floor($abs) ? 0 : 2));
}

function format_date(?string $date, string $format = 'M j, Y'): string
{
    if ($date === null || $date === '') {
        return '—';
    }
    try {
        $value = new DateTimeImmutable($date);
        if (locale() === 'th' && $format === 'M j, Y') {
            return $value->format('j') . ' ' . localized_month((int) $value->format('n'), true) . ' ' . localized_date_year($value);
        }
        return $value->format($format);
    } catch (Throwable) {
        return (string) $date;
    }
}

function format_datetime(?string $datetime, string $format = 'M j, Y · g:i A'): string
{
    if ($datetime === null || $datetime === '') {
        return '—';
    }
    try {
        $value = new DateTimeImmutable($datetime);
        if (locale() === 'th' && $format === 'M j, Y · g:i A') {
            return format_date($datetime) . ' · ' . $value->format('H:i');
        }
        return $value->format($format);
    } catch (Throwable) {
        return (string) $datetime;
    }
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $parts = array_values(array_filter($parts, static fn ($p) => $p !== ''));
    if ($parts === []) {
        return 'P';
    }
    $first = mb_substr($parts[0], 0, 1);
    $last = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';
    return mb_strtoupper($first . $last);
}

function first_name(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    return $parts[0] ?? $name;
}

function greeting(): string
{
    $hour = (int) date('G');
    if ($hour < 12) {
        return t('Good morning');
    }
    if ($hour < 18) {
        return t('Good afternoon');
    }
    return t('Good evening');
}

function doc_type_meta(string $type): array
{
    return match ($type) {
        'quotation' => ['label' => t('Quotation'), 'plural' => t('Quotations'), 'tone' => 'violet'],
        'invoice' => ['label' => t('Invoice'), 'plural' => t('Invoices'), 'tone' => 'blue'],
        'receipt' => ['label' => t('Receipt'), 'plural' => t('Receipts'), 'tone' => 'green'],
        default => ['label' => ucfirst($type), 'plural' => ucfirst($type) . 's', 'tone' => 'gray'],
    };
}

function document_statuses(string $type): array
{
    return match ($type) {
        'quotation' => ['draft' => t('Draft'), 'sent' => t('Sent'), 'accepted' => t('Accepted'), 'declined' => t('Declined'), 'expired' => t('Expired')],
        'invoice' => ['draft' => t('Draft'), 'sent' => t('Sent'), 'void' => t('Void')],
        'receipt' => ['draft' => t('Draft'), 'issued' => t('Issued'), 'void' => t('Void')],
        default => ['draft' => 'Draft'],
    };
}

function payment_methods(): array
{
    return [t('Bank transfer'), t('Cash'), t('Credit card'), t('Debit card'), t('Mobile payment'), t('Cheque'), t('Other')];
}

function payment_method_slugs(): array
{
    return ['bank_transfer', 'cash', 'credit_card', 'debit_card', 'mobile_payment', 'cheque', 'other'];
}

function payment_method_label(?string $value): string
{
    if ($value === null || $value === '') {
        return '—';
    }
    $labels = [
        'bank_transfer' => 'Bank transfer', 'cash' => 'Cash', 'credit_card' => 'Credit card',
        'debit_card' => 'Debit card', 'mobile_payment' => 'Mobile payment', 'cheque' => 'Cheque', 'other' => 'Other',
    ];
    return isset($labels[$value]) ? t($labels[$value]) : ucwords(str_replace('_', ' ', $value));
}

function document_display_status(array $doc): array
{
    $status = (string) ($doc['status'] ?? 'draft');
    $type = (string) ($doc['type'] ?? '');

    if ($type === 'invoice'
        && in_array($status, ['sent', 'partially_paid'], true)
        && !empty($doc['due_date'])
        && (string) $doc['due_date'] < today()
        && ((float) ($doc['total'] ?? 0) - (float) ($doc['amount_paid'] ?? 0)) > 0.004
    ) {
        return ['label' => t('Overdue'), 'tone' => 'red', 'raw' => 'overdue'];
    }

    $map = [
        'draft' => ['label' => t('Draft'), 'tone' => 'gray'],
        'sent' => ['label' => t('Sent'), 'tone' => 'blue'],
        'accepted' => ['label' => t('Accepted'), 'tone' => 'green'],
        'declined' => ['label' => t('Declined'), 'tone' => 'red'],
        'expired' => ['label' => t('Expired'), 'tone' => 'gray'],
        'partially_paid' => ['label' => t('Partially paid'), 'tone' => 'amber'],
        'paid' => ['label' => t('Paid'), 'tone' => 'green'],
        'void' => ['label' => t('Void'), 'tone' => 'gray'],
        'issued' => ['label' => t('Issued'), 'tone' => 'green'],
    ];
    $entry = $map[$status] ?? ['label' => ucfirst(str_replace('_', ' ', $status)), 'tone' => 'gray'];
    return ['label' => $entry['label'], 'tone' => $entry['tone'], 'raw' => $status];
}

function badge(string $label, string $tone = 'gray'): string
{
    return '<span class="badge badge-' . e($tone) . '">' . e($label) . '</span>';
}

function status_badge(array $doc): string
{
    $status = document_display_status($doc);
    return badge($status['label'], $status['tone']);
}

function type_badge(string $type): string
{
    $meta = doc_type_meta($type);
    return badge($meta['label'], $meta['tone']);
}

function doc_type_icon(string $type, string $class = ''): string
{
    $meta = doc_type_meta($type);
    $iconName = match ($type) {
        'quotation' => 'edit',
        'invoice' => 'file',
        'receipt' => 'receipt',
        default => 'file',
    };
    return '<span class="type-icon tone-' . e($meta['tone']) . ($class !== '' ? ' ' . e($class) : '') . '">' . icon($iconName) . '</span>';
}

function is_dev_mail(): bool
{
    return config('app.env') === 'local' && config('mail.driver') === 'log';
}

function icon(string $name, string $class = ''): string
{
    $icons = [
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8M8 9h2"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1.08-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1.08 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'building' => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M12 6h.01M16 6h.01M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'check-circle' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/>',
        'alert' => '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4M12 17h.01"/>',
        'trash' => '<path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6M10 11v6M14 11v6"/>',
        'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'printer' => '<path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
        'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.59 13.51 6.83 3.98M15.41 6.51l-6.82 3.98"/>',
        'link' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
        'arrow-right' => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'arrow-left' => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
        'receipt' => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1z"/><path d="M8 7h8M8 11h8M8 15h5"/>',
        'banknote' => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'copy' => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
        'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
        'sparkles' => '<path d="m12 3-1.9 5.8L4 10.7l6.1 1.9L12 18.5l1.9-5.9 6.1-1.9-6.1-1.9z"/><path d="M5 3v4M3 5h4M19 17v4M17 19h4"/>',
        'lock' => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'user-plus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'globe' => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
        'filter' => '<path d="M22 3H2l8 9.46V19l4 2v-8.54z"/>',
        'trending' => '<path d="m23 6-9.5 9.5-5-5L1 18"/><path d="M17 6h6v6"/>',
        'refresh' => '<path d="M3 12a9 9 0 0 1 15-6.7L21 8M21 3v5h-5M21 12a9 9 0 0 1-15 6.7L3 16M3 21v-5h5"/>',
        'card' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
        'more' => '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
        'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        'external' => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6M10 14 21 3"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>',
        'moon' => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>',
        'layers' => '<path d="m12 2 9 5-9 5-9-5z"/><path d="m3 12 9 5 9-5M3 17l9 5 9-5"/>',
    ];
    $path = $icons[$name] ?? $icons['file'];
    $classAttr = $class !== '' ? ' ' . e($class) : '';
    return '<svg class="icon' . $classAttr . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

function brand_mark(string $class = ''): string
{
    $classAttr = $class !== '' ? ' ' . e($class) : '';
    return '<span class="brand-mark' . $classAttr . '"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3.5h7l4 4V19a1.5 1.5 0 0 1-1.5 1.5h-9A1.5 1.5 0 0 1 6 19V5a1.5 1.5 0 0 1 1-1.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M14 3.5v4.5h4M9 12h5.5M9 15.5h3.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span>';
}

function company_avatar(?array $company, string $class = ''): string
{
    $name = (string) ($company['name'] ?? 'Company');
    $tone = (int) (($company['id'] ?? crc32($name)) % 5);
    return '<span class="company-avatar tone-' . $tone . ($class !== '' ? ' ' . e($class) : '') . '">' . e(initials($name)) . '</span>';
}
