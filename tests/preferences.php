<?php
declare(strict_types=1);

/**
 * End-to-end HTTP test for language and theme preferences.
 *
 * Usage (with the app running):
 *   C:\xampp\php\php.exe tests\preferences.php http://localhost/powerdocs
 *
 * Uses the seeded demo owner account and an existing public share link.
 * Preferences live in cookies, so no application data is created or changed.
 */

require_once __DIR__ . '/../app/bootstrap.php';

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8080', '/');
$cookieFile = tempnam(sys_get_temp_dir(), 'powerdocs_prefs_');
$checks = 0;
$failures = [];

function check(bool $condition, string $label, string $detail = ''): void
{
    global $checks, $failures;
    $checks++;
    if ($condition) {
        fwrite(STDOUT, "  PASS  {$label}\n");
        return;
    }
    $failures[] = $label . ($detail !== '' ? ' — ' . $detail : '');
    fwrite(STDOUT, "  FAIL  {$label}" . ($detail !== '' ? ' — ' . $detail : '') . "\n");
}

function need(bool $condition, string $label, string $detail = ''): void
{
    check($condition, $label, $detail);
    if (!$condition) {
        throw new RuntimeException('Required step failed: ' . $label);
    }
}

function csrf_from_body(string $body): string
{
    if (!preg_match('/name="_token"\s+value="([a-f0-9]+)"/', $body, $m)) {
        throw new RuntimeException('Could not find a CSRF token in the page.');
    }
    return $m[1];
}

/**
 * @return array{status:int,headers:string,body:string,location:?string}
 */
function req(string $method, string $path, array $data = []): array
{
    global $base, $cookieFile;
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $base . $path,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 40,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_USERAGENT => 'PowerDocsPreferencesTest/1.0',
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
    ]);
    if (strtoupper($method) === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    }
    $raw = curl_exec($ch);
    if ($raw === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('HTTP request failed: ' . $error);
    }
    $info = curl_getinfo($ch);
    $headerSize = (int) $info['header_size'];
    $headers = substr($raw, 0, $headerSize);
    $body = substr($raw, $headerSize);
    $location = preg_match('/^Location:\s*(.+)$/mi', $headers, $m) ? trim($m[1]) : null;
    curl_close($ch);
    return [
        'status' => (int) $info['http_code'],
        'headers' => $headers,
        'body' => $body,
        'location' => $location,
    ];
}

try {
    // Baseline: English, light theme.
    $login = req('GET', '/login');
    need($login['status'] === 200, 'Login page loads');
    check(str_contains($login['body'], '<html lang="en" data-theme="light">'), 'Default page is English and light');
    check(str_contains($login['body'], 'Welcome back'), 'Default login page is in English');
    check(str_contains($login['body'], '/preferences/language"') && str_contains($login['body'], '/preferences/theme"'), 'Language and theme controls are present on auth pages');

    // Switch to Thai.
    $thai = req('POST', '/preferences/language', [
        '_token' => csrf_from_body($login['body']),
        'language' => 'th',
        'redirect_to' => '/login',
    ]);
    need($thai['status'] === 200, 'Language preference redirects back to the login page');
    check((bool) preg_match('/^Set-Cookie:\s*powerdocs_lang=th\b/mi', $thai['headers']), 'Language cookie is set to th');
    check((bool) preg_match('/^Set-Cookie:\s*powerdocs_lang=th\b[^\r\n]*HttpOnly/mi', $thai['headers']), 'Language cookie is HttpOnly');
    check((bool) preg_match('/^Set-Cookie:\s*powerdocs_lang=th\b[^\r\n]*SameSite=Lax/mi', $thai['headers']), 'Language cookie uses SameSite=Lax');
    check(str_contains($thai['body'], '<html lang="th" data-theme="light">'), 'Page renders Thai language and light theme');
    check(str_contains($thai['body'], 'ยินดีต้อนรับกลับ'), 'Login page now shows Thai copy');
    check(!str_contains($thai['body'], 'Welcome back'), 'English login heading is replaced by Thai');

    $landing = req('GET', '/');
    check($landing['status'] === 200 && str_contains($landing['body'], '<html lang="th" data-theme="light">'), 'Thai language persists on the public landing page');
    check(str_contains($landing['body'], 'เอกสารที่ขับเคลื่อนธุรกิจของคุณ'), 'Landing page headline is translated');
    check(str_contains($landing['body'], 'v' . app_version()), 'Landing footer shows the current application version');

    // Switch to dark.
    $dark = req('POST', '/preferences/theme', [
        '_token' => csrf_from_body($landing['body']),
        'theme' => 'dark',
        'redirect_to' => '/',
    ]);
    need($dark['status'] === 200, 'Theme preference redirects back to the landing page');
    check((bool) preg_match('/^Set-Cookie:\s*powerdocs_theme=dark\b/mi', $dark['headers']), 'Theme cookie is set to dark');
    check((bool) preg_match('/^Set-Cookie:\s*powerdocs_theme=dark\b[^\r\n]*HttpOnly/mi', $dark['headers']), 'Theme cookie is HttpOnly');
    check(str_contains($dark['body'], '<html lang="th" data-theme="dark">'), 'Page renders Thai language and dark theme');
    check(str_contains($dark['body'], 'name="theme" value="light"'), 'Theme toggle now offers switching back to light');
    check(str_contains($dark['body'], 'aria-label="เปลี่ยนเป็นธีมสว่าง"'), 'Theme toggle label is translated');

    $loginDark = req('GET', '/login');
    check(str_contains($loginDark['body'], '<html lang="th" data-theme="dark">'), 'Language and theme persist across pages');

    // Invalid values are ignored without overwriting the saved preference.
    $badLanguage = req('POST', '/preferences/language', [
        '_token' => csrf_from_body($loginDark['body']),
        'language' => 'de',
        'redirect_to' => '/login',
    ]);
    check($badLanguage['status'] === 200, 'Unsupported language request still redirects back');
    check(!preg_match('/^Set-Cookie:\s*powerdocs_lang=/mi', $badLanguage['headers']), 'Unsupported language does not set a cookie');
    check(str_contains($badLanguage['body'], '<html lang="th" data-theme="dark">'), 'Unsupported language leaves Thai and dark active');

    $badTheme = req('POST', '/preferences/theme', [
        '_token' => csrf_from_body($badLanguage['body']),
        'theme' => 'neon',
        'redirect_to' => '/login',
    ]);
    check(!preg_match('/^Set-Cookie:\s*powerdocs_theme=/mi', $badTheme['headers']), 'Unsupported theme does not set a cookie');
    check(str_contains($badTheme['body'], '<html lang="th" data-theme="dark">'), 'Unsupported theme leaves Thai and dark active');

    // CSRF protection.
    $csrfFail = req('POST', '/preferences/language', ['language' => 'en']);
    check($csrfFail['status'] === 419, 'Preference change without a CSRF token is rejected');
    check(str_contains($csrfFail['body'], 'เซสชันหมดอายุ'), 'Rejected preference change shows the translated error screen');
    check(str_contains(req('GET', '/login')['body'], '<html lang="th" data-theme="dark">'), 'Rejected request did not change saved preferences');

    // Workspace screens inherit language and theme after sign in.
    $loginPage = req('GET', '/login');
    $dashboard = req('POST', '/login', [
        '_token' => csrf_from_body($loginPage['body']),
        'email' => 'demo@powerdocs.local',
        'password' => 'PowerDocs!2026',
    ]);
    need($dashboard['status'] === 200, 'Demo owner signs in');
    check(str_contains($dashboard['body'], '<html lang="th" data-theme="dark">'), 'Workspace renders in Thai with the dark theme');
    check(str_contains($dashboard['body'], 'ภาพรวม'), 'Dashboard shows Thai content');
    check(str_contains($dashboard['body'], 'topbar-prefs') && str_contains($dashboard['body'], 'sidebar-prefs'), 'Workspace exposes preference controls for desktop and mobile');

    // Toggle theme inside the workspace.
    $light = req('POST', '/preferences/theme', [
        '_token' => csrf_from_body($dashboard['body']),
        'theme' => 'light',
        'redirect_to' => '/dashboard',
    ]);
    check(str_contains($light['body'], '<html lang="th" data-theme="light">'), 'Theme toggle works inside the workspace');
    check(str_contains($light['body'], 'name="theme" value="dark"'), 'Workspace toggle offers switching to dark');
    req('POST', '/preferences/theme', [
        '_token' => csrf_from_body($light['body']),
        'theme' => 'dark',
        'redirect_to' => '/dashboard',
    ]);

    // Public share/print pages stay light even when dark mode is selected.
    $shareToken = db()->query("SELECT public_token FROM documents WHERE public_token IS NOT NULL AND public_token <> '' ORDER BY id ASC LIMIT 1")->fetchColumn();
    need(is_string($shareToken) && $shareToken !== '', 'A seeded public share link is available');
    $share = req('GET', '/share/' . rawurlencode($shareToken));
    check($share['status'] === 200, 'Shared document page loads');
    check(str_contains($share['body'], '<html lang="th" data-theme="light">'), 'Shared document is Thai but forced to light theme');
    check((bool) preg_match('/[\x{0E00}-\x{0E7F}]/u', $share['body']), 'Shared document content is translated');
    check(str_contains($share['body'], 'เอกสารที่แชร์'), 'Shared document toolbar is translated');

    // Sign out and confirm preferences persist for signed-out screens.
    $logout = req('POST', '/logout', ['_token' => csrf_from_body($light['body'])]);
    check(str_contains($logout['body'], '<html lang="th" data-theme="dark">'), 'Preferences persist after signing out');
} catch (Throwable $e) {
    $failures[] = 'Exception: ' . $e->getMessage();
    fwrite(STDERR, "\nTEST EXCEPTION: " . $e->getMessage() . "\n");
} finally {
    if (is_string($cookieFile) && is_file($cookieFile)) {
        @unlink($cookieFile);
    }
}

fwrite(STDOUT, "\n" . str_repeat('-', 60) . "\n");
fwrite(STDOUT, "Checks: {$checks} · Failures: " . count($failures) . "\n");
if ($failures !== []) {
    foreach ($failures as $failure) {
        fwrite(STDOUT, '  ✗ ' . $failure . "\n");
    }
    exit(1);
}
fwrite(STDOUT, "All preference checks passed.\n");
exit(0);
