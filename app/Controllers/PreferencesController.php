<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class PreferencesController extends Controller
{
    public function language(): void
    {
        $language = strtolower((string) ($_POST['language'] ?? ''));
        if (in_array($language, ['en', 'th'], true)) {
            $this->remember('powerdocs_lang', $language);
        }
        $this->redirectBack();
    }

    public function theme(): void
    {
        $theme = strtolower((string) ($_POST['theme'] ?? ''));
        if (in_array($theme, ['light', 'dark'], true)) {
            $this->remember('powerdocs_theme', $theme);
        }
        $this->redirectBack();
    }

    private function remember(string $name, string $value): void
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        setcookie($name, $value, [
            'expires' => time() + 31536000,
            'path' => base_url() !== '' ? base_url() : '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[$name] = $value;
    }

    private function redirectBack(): void
    {
        $target = (string) ($_POST['redirect_to'] ?? '/');
        if ($target === '' || !str_starts_with($target, '/') || str_starts_with($target, '//') || str_contains($target, '\\')) {
            $target = '/';
        }
        redirect($target);
    }
}
