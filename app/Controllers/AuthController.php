<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\CompanyService;
use App\Support\Mailer;
use DateTimeImmutable;
use PDO;
use Throwable;

final class AuthController extends Controller
{
    public function showSignup(): void
    {
        require_guest();
        if (isset($_GET['new'])) {
            unset($_SESSION['pending_email'], $_SESSION['dev_code']);
        }
        $this->view('auth/signup', [
            'title' => t('Create your account'),
            'metaDescription' => t('Create a free PowerDocs account to manage quotations, invoices and receipts across multiple companies.'),
        ], 'auth');
    }

    public function signup(): void
    {
        require_guest();

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $companyName = trim((string) ($_POST['company_name'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        $errors = [];
        if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
            $errors['full_name'] = t('Enter your full name (2–120 characters).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $errors['email'] = t('Enter a valid email address.');
        }
        if (mb_strlen($companyName) < 2 || mb_strlen($companyName) > 150) {
            $errors['company_name'] = t('Enter your company name (2–150 characters).');
        }
        if (strlen($password) < 8 || strlen($password) > 128) {
            $errors['password'] = t('Use a password between 8 and 128 characters.');
        } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            $errors['password'] = t('Include at least one letter and one number in your password.');
        }
        if ($password !== $confirm) {
            $errors['password_confirmation'] = t('The passwords do not match.');
        }

        $input = ['full_name' => $fullName, 'email' => $email, 'company_name' => $companyName];
        if ($errors !== []) {
            flash_errors($errors, $input);
            redirect('/signup');
        }

        $pdo = db();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $existing = $stmt->fetch() ?: null;

        if ($existing && $existing['email_verified_at'] !== null) {
            flash_errors(['email' => t('An account with this email already exists. Sign in instead.')], $input);
            redirect('/signup');
        }

        $now = now();
        $cooldown = (int) config('auth.resend_cooldown_seconds', 60);
        $sentAt = $existing && !empty($existing['verification_sent_at']) ? strtotime((string) $existing['verification_sent_at']) : null;
        $expiresAt = $existing && !empty($existing['verification_expires_at']) ? strtotime((string) $existing['verification_expires_at']) : null;
        $sentRecently = $sentAt !== null
            && (time() - $sentAt) < $cooldown
            && $expiresAt !== null
            && $expiresAt > time()
            && !empty($existing['verification_code_hash']);

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $code = $this->newCode();
        $expiry = date('Y-m-d H:i:s', time() + ((int) config('auth.verification_ttl_minutes', 10) * 60));

        if ($existing) {
            $userId = (int) $existing['id'];
            if ($sentRecently) {
                $stmt = $pdo->prepare(
                    'UPDATE users SET full_name = ?, password_hash = ?, pending_company_name = ?, updated_at = ? WHERE id = ?'
                );
                $stmt->execute([$fullName, $passwordHash, $companyName, $now, $userId]);
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE users SET full_name = ?, password_hash = ?, pending_company_name = ?,
                        verification_code_hash = ?, verification_expires_at = ?, verification_attempts = 0,
                        verification_sent_at = ?, updated_at = ?
                     WHERE id = ?'
                );
                $stmt->execute([$fullName, $passwordHash, $companyName, $this->hashCode($code), $expiry, $now, $now, $userId]);
            }
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO users
                    (full_name, email, password_hash, pending_company_name, verification_code_hash,
                     verification_expires_at, verification_attempts, verification_sent_at, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?)'
            );
            $stmt->execute([$fullName, $email, $passwordHash, $companyName, $this->hashCode($code), $expiry, $now, $now, $now]);
            $userId = (int) $pdo->lastInsertId();
        }

        $_SESSION['pending_email'] = $email;

        if ($sentRecently) {
            flash('info', t('We already sent a verification code to :email in the last minute. Enter that code below, or resend it when the timer ends.', ['email' => $email]));
            redirect('/verify');
        }

        unset($_SESSION['dev_code']);
        if ($this->deliverCode($email, $fullName, $code)) {
            if (is_dev_mail()) {
                $_SESSION['dev_code'] = ['code' => $code, 'email' => $email];
            }
            flash('success', t('We sent a 6-digit verification code to :email. Enter it below to activate your account.', ['email' => $email]));
        }
        redirect('/verify');
    }

    public function showVerify(): void
    {
        if (auth_user() !== null) {
            redirect('/dashboard');
        }

        $email = (string) ($_SESSION['pending_email'] ?? '');
        if ($email === '') {
            flash('info', t('Create an account or sign in to continue.'));
            redirect('/login');
        }

        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user) {
            unset($_SESSION['pending_email'], $_SESSION['dev_code']);
            redirect('/signup');
        }
        if ($user['email_verified_at'] !== null) {
            unset($_SESSION['pending_email'], $_SESSION['dev_code']);
            flash('success', t('Your email is already verified. Sign in to continue.'));
            redirect('/login');
        }

        $resendIn = 0;
        if (!empty($user['verification_sent_at'])) {
            $resendIn = max(0, (int) config('auth.resend_cooldown_seconds', 60) - (time() - (int) strtotime((string) $user['verification_sent_at'])));
        }
        $devCode = $_SESSION['dev_code'] ?? null;
        if (is_array($devCode) && (($devCode['email'] ?? '') !== $email)) {
            $devCode = null;
        }

        $this->view('auth/verify', [
            'title' => t('Verify your email'),
            'email' => $email,
            'resendIn' => $resendIn,
            'ttlMinutes' => (int) config('auth.verification_ttl_minutes', 10),
            'devCode' => is_array($devCode) ? (string) $devCode['code'] : null,
        ], 'auth');
    }

    public function verify(): void
    {
        require_guest();

        $email = (string) ($_SESSION['pending_email'] ?? '');
        if ($email === '') {
            flash('info', t('Enter the email you signed up with to continue.'));
            redirect('/signup');
        }

        $pdo = db();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user) {
            unset($_SESSION['pending_email'], $_SESSION['dev_code']);
            redirect('/signup');
        }
        if ($user['email_verified_at'] !== null) {
            unset($_SESSION['pending_email'], $_SESSION['dev_code']);
            flash('success', t('Your email is already verified. Sign in to continue.'));
            redirect('/login');
        }

        $code = preg_replace('/\D/', '', (string) ($_POST['code'] ?? '')) ?? '';
        if (strlen($code) !== 6) {
            flash('error', t('Enter the 6-digit code from your verification email.'));
            redirect('/verify');
        }

        if (empty($user['verification_code_hash']) || empty($user['verification_expires_at']) || (int) strtotime((string) $user['verification_expires_at']) < time()) {
            flash('error', t('This verification code has expired. Request a new code below.'));
            redirect('/verify');
        }

        $maxAttempts = (int) config('auth.max_verify_attempts', 5);
        if ((int) $user['verification_attempts'] >= $maxAttempts) {
            flash('error', t('Too many incorrect attempts. Request a new verification code.'));
            redirect('/verify');
        }

        if (!hash_equals((string) $user['verification_code_hash'], $this->hashCode($code))) {
            $attempts = (int) $user['verification_attempts'] + 1;
            $stmt = $pdo->prepare('UPDATE users SET verification_attempts = ?, updated_at = ? WHERE id = ?');
            $stmt->execute([$attempts, now(), (int) $user['id']]);
            $remaining = $maxAttempts - $attempts;
            if ($remaining <= 0) {
                flash('error', t('That code is not correct and you have used all attempts. Request a new verification code.'));
            } else {
                flash('error', tn('That code is not correct. :count attempt remaining.', 'That code is not correct. :count attempts remaining.', $remaining, ['count' => $remaining]));
            }
            redirect('/verify');
        }

        $companyName = trim((string) ($user['pending_company_name'] ?? ''));
        if ($companyName === '') {
            $companyName = 'My Company';
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id, email_verified_at, pending_company_name FROM users WHERE id = ? FOR UPDATE');
            $stmt->execute([(int) $user['id']]);
            $locked = $stmt->fetch();
            if (!$locked) {
                throw new \RuntimeException('Account no longer exists.');
            }
            if ($locked['email_verified_at'] !== null) {
                $pdo->rollBack();
                unset($_SESSION['pending_email'], $_SESSION['dev_code']);
                flash('success', t('Your email is already verified. Sign in to continue.'));
                redirect('/login');
            }

            $now = now();
            $stmt = $pdo->prepare(
                'UPDATE users SET email_verified_at = ?, verification_code_hash = NULL, verification_expires_at = NULL,
                    verification_attempts = 0, verification_sent_at = NULL, pending_company_name = NULL, updated_at = ?
                 WHERE id = ?'
            );
            $stmt->execute([$now, $now, (int) $user['id']]);

            $companyName = trim((string) ($locked['pending_company_name'] ?? '')) ?: $companyName;
            $companyId = CompanyService::createCompany((int) $user['id'], $companyName);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE email = ?');
        $stmt->execute([$email]);

        unset($_SESSION['pending_email'], $_SESSION['dev_code'], $_SESSION['intended_url']);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['current_company_id'] = $companyId;
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));

        flash('success', t('Email verified — your workspace is ready. Welcome to PowerDocs!'));
        redirect('/dashboard');
    }

    public function resend(): void
    {
        require_guest();

        $email = (string) ($_SESSION['pending_email'] ?? '');
        if ($email === '') {
            flash('info', t('Enter the email you signed up with to continue.'));
            redirect('/signup');
        }

        $pdo = db();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user) {
            unset($_SESSION['pending_email'], $_SESSION['dev_code']);
            redirect('/signup');
        }
        if ($user['email_verified_at'] !== null) {
            unset($_SESSION['pending_email'], $_SESSION['dev_code']);
            flash('success', t('Your email is already verified. Sign in to continue.'));
            redirect('/login');
        }

        $cooldown = (int) config('auth.resend_cooldown_seconds', 60);
        $sentAt = !empty($user['verification_sent_at']) ? (int) strtotime((string) $user['verification_sent_at']) : null;
        if ($sentAt !== null && (time() - $sentAt) < $cooldown) {
            $wait = max(1, $cooldown - (time() - $sentAt));
            flash('warning', tn('Please wait :count second before requesting another code.', 'Please wait :count seconds before requesting another code.', $wait, ['count' => $wait]));
            redirect('/verify');
        }

        $code = $this->newCode();
        $this->storeFreshCode((int) $user['id'], $code);
        unset($_SESSION['dev_code']);

        if ($this->deliverCode($email, (string) $user['full_name'], $code)) {
            if (is_dev_mail()) {
                $_SESSION['dev_code'] = ['code' => $code, 'email' => $email];
            }
            flash('success', t('A new verification code is on its way to :email.', ['email' => $email]));
        }
        redirect('/verify');
    }

    public function showLogin(): void
    {
        require_guest();
        $emailPrefill = trim((string) ($_GET['email'] ?? ''));
        $this->view('auth/login', [
            'title' => t('Sign in'),
            'metaDescription' => t('Sign in to your PowerDocs workspace.'),
            'emailPrefill' => filter_var($emailPrefill, FILTER_VALIDATE_EMAIL) ? $emailPrefill : '',
        ], 'auth');
    }

    public function login(): void
    {
        require_guest();

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $email === '' || $password === '') {
            flash_errors(['email' => t('Enter your email address and password.')], ['email' => $email]);
            redirect('/login');
        }

        $pdo = db();
        $ip = client_ip();
        $maxAttempts = (int) config('auth.login_max_attempts', 5);
        $decayMinutes = (int) config('auth.login_decay_minutes', 15);
        $decaySeconds = $decayMinutes * 60;
        $windowStart = date('Y-m-d H:i:s', time() - $decaySeconds);

        $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([date('Y-m-d H:i:s', time() - 86400)]);

        $stmt = $pdo->prepare('SELECT attempted_at FROM login_attempts WHERE email = ? AND ip = ? AND attempted_at >= ? ORDER BY attempted_at ASC');
        $stmt->execute([$email, $ip, $windowStart]);
        $attempts = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (count($attempts) >= $maxAttempts) {
            $oldestRelevant = (string) $attempts[count($attempts) - $maxAttempts];
            $retryAt = (int) strtotime($oldestRelevant) + $decaySeconds;
            $minutes = max(1, (int) ceil(($retryAt - time()) / 60));
            flash('error', tn('Too many sign-in attempts. Please try again in :count minute.', 'Too many sign-in attempts. Please try again in :count minutes.', $minutes, ['count' => $minutes]));
            flash_errors([], ['email' => $email]);
            redirect('/login');
        }

        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            $pdo->prepare('INSERT INTO login_attempts (email, ip, attempted_at) VALUES (?, ?, ?)')->execute([$email, $ip, now()]);
            $remaining = $maxAttempts - count($attempts) - 1;
            $message = t('Email or password is incorrect.');
            if ($remaining > 0 && $remaining <= 2) {
                $message .= ' ' . tn(':count attempt remaining.', ':count attempts remaining.', $remaining, ['count' => $remaining]);
            } elseif ($remaining <= 0) {
                $message = t('Email or password is incorrect. Too many attempts — please wait :count minutes before trying again.', ['count' => $decayMinutes]);
            }
            flash_errors(['email' => $message], ['email' => $email]);
            redirect('/login');
        }

        $pdo->prepare('DELETE FROM login_attempts WHERE email = ? AND ip = ?')->execute([$email, $ip]);

        if ($user['email_verified_at'] === null) {
            $_SESSION['pending_email'] = $email;
            $cooldown = (int) config('auth.resend_cooldown_seconds', 60);
            $sentAt = !empty($user['verification_sent_at']) ? (int) strtotime((string) $user['verification_sent_at']) : null;
            $expiresAt = !empty($user['verification_expires_at']) ? (int) strtotime((string) $user['verification_expires_at']) : 0;
            $codeStillFresh = $sentAt !== null && (time() - $sentAt) < $cooldown && $expiresAt > time() && !empty($user['verification_code_hash']);

            if ($codeStillFresh) {
                flash('info', t('Your email is not verified yet. Enter the code we recently sent to :email.', ['email' => $email]));
            } else {
                $code = $this->newCode();
                $this->storeFreshCode((int) $user['id'], $code);
                unset($_SESSION['dev_code']);
                if ($this->deliverCode($email, (string) $user['full_name'], $code)) {
                    if (is_dev_mail()) {
                        $_SESSION['dev_code'] = ['code' => $code, 'email' => $email];
                    }
                    flash('info', t('Your email is not verified yet. We sent a fresh verification code to :email.', ['email' => $email]));
                }
            }
            redirect('/verify');
        }

        $now = now();
        $params = [$now, $now, (int) $user['id']];
        $sql = 'UPDATE users SET last_login_at = ?, updated_at = ? WHERE id = ?';
        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $sql = 'UPDATE users SET last_login_at = ?, updated_at = ?, password_hash = ? WHERE id = ?';
            $params = [$now, $now, password_hash($password, PASSWORD_DEFAULT), (int) $user['id']];
        }
        $pdo->prepare($sql)->execute($params);

        $stmt = $pdo->prepare(
            'SELECT c.id FROM companies c
             INNER JOIN company_members cm ON cm.company_id = c.id
             WHERE cm.user_id = ? ORDER BY c.id ASC LIMIT 1'
        );
        $stmt->execute([(int) $user['id']]);
        $firstCompanyId = $stmt->fetchColumn();

        $intended = $_SESSION['intended_url'] ?? null;
        unset($_SESSION['pending_email'], $_SESSION['dev_code'], $_SESSION['intended_url']);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['current_company_id'] = $firstCompanyId ? (int) $firstCompanyId : null;
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));

        flash('success', t('Welcome back, :name.', ['name' => first_name((string) $user['full_name'])]));
        if (is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//')) {
            redirect($intended);
        }
        if ($firstCompanyId) {
            redirect('/dashboard');
        }
        redirect((int) ($user['is_admin'] ?? 0) === 1 ? '/admin/documents' : '/companies/create');
    }

    public function logout(): void
    {
        if (auth_user() === null) {
            redirect('/login');
        }
        $_SESSION = [];
        session_regenerate_id(true);
        flash('success', t('You have been signed out.'));
        redirect('/login');
    }

    private function newCode(): string
    {
        return (string) random_int(100000, 999999);
    }

    private function hashCode(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    private function storeFreshCode(int $userId, string $code): void
    {
        $now = now();
        $expires = date('Y-m-d H:i:s', time() + ((int) config('auth.verification_ttl_minutes', 10) * 60));
        $stmt = db()->prepare(
            'UPDATE users SET verification_code_hash = ?, verification_expires_at = ?, verification_attempts = 0,
                verification_sent_at = ?, updated_at = ? WHERE id = ?'
        );
        $stmt->execute([$this->hashCode($code), $expires, $now, $now, $userId]);
    }

    private function deliverCode(string $email, string $name, string $code): bool
    {
        $ttl = (int) config('auth.verification_ttl_minutes', 10);
        $html = render_email('emails/verify', [
            'name' => $name,
            'code' => $code,
            'ttlMinutes' => $ttl,
            'verifyUrl' => absolute_url('/verify'),
            'appName' => (string) config('app.name', 'PowerDocs'),
        ]);

        try {
            Mailer::send($email, $name, t('Your :app verification code: :code', ['app' => config('app.name', 'PowerDocs'), 'code' => $code]), $html);
            return true;
        } catch (Throwable $e) {
            error_log('[PowerDocs] Could not send verification email: ' . $e->getMessage());
            $detail = config('app.env') === 'local' ? ' ' . $e->getMessage() : '';
            flash('warning', t('We could not send the verification email right now.:detail Use “Resend code” to try again.', ['detail' => $detail]));
            return false;
        }
    }
}
