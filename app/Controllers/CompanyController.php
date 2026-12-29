<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\CompanyService;
use Throwable;

final class CompanyController extends Controller
{
    public function create(): void
    {
        require_auth();
        $this->view('company/create', [
            'title' => t('Create a company'),
            'backUrl' => user_companies() !== [] ? url('/dashboard') : url('/'),
            'backLabel' => user_companies() !== [] ? t('Back to dashboard') : t('Back to home'),
        ], 'auth');
    }

    public function store(): void
    {
        require_auth();
        $user = auth_user();

        $name = trim((string) ($_POST['name'] ?? ''));
        $currency = strtoupper(trim((string) ($_POST['currency'] ?? 'USD')));
        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errors['name'] = t('Enter a company name (2–150 characters).');
        }
        if (!array_key_exists($currency, supported_currencies())) {
            $errors['currency'] = t('Choose a supported currency.');
        }
        if ($errors !== []) {
            flash_errors($errors, ['name' => $name, 'currency' => $currency]);
            redirect('/companies/create');
        }

        $companyId = CompanyService::createCompany((int) $user['id'], $name, ['currency' => $currency]);
        $_SESSION['current_company_id'] = $companyId;
        flash('success', t(':name is ready. Add your first customer and create a document.', ['name' => $name]));
        redirect('/dashboard');
    }

    public function switch(): void
    {
        require_auth();
        $user = auth_user();
        $companyId = (int) ($_POST['company_id'] ?? 0);
        $membership = $companyId > 0 ? CompanyService::membership($companyId, (int) $user['id']) : null;
        if (!$membership) {
            flash('error', t('That company workspace is not available for your account.'));
            redirect('/dashboard');
        }

        $_SESSION['current_company_id'] = $companyId;
        $stmt = db()->prepare('SELECT name FROM companies WHERE id = ? LIMIT 1');
        $stmt->execute([$companyId]);
        $name = (string) ($stmt->fetchColumn() ?: 'company');
        flash('success', t('Switched to :name.', ['name' => $name]));
        redirect('/dashboard');
    }

    public function settings(): void
    {
        $company = require_company();
        $stmt = db()->prepare(
            "SELECT u.id, u.full_name, u.email, cm.role, cm.created_at
             FROM company_members cm
             INNER JOIN users u ON u.id = cm.user_id
             WHERE cm.company_id = ?
             ORDER BY FIELD(cm.role, 'owner', 'admin', 'officer', 'viewer'), u.full_name ASC"
        );
        $stmt->execute([(int) $company['id']]);
        $members = $stmt->fetchAll();

        $this->view('company/settings', [
            'title' => t('Company settings'),
            'company' => $company,
            'members' => $members,
            'canManage' => can_manage_company(),
            'isOwner' => is_company_owner(),
        ]);
    }

    public function update(): void
    {
        $company = require_company_manager();

        $input = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'legal_name' => trim((string) ($_POST['legal_name'] ?? '')),
            'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'website' => trim((string) ($_POST['website'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
            'city' => trim((string) ($_POST['city'] ?? '')),
            'state' => trim((string) ($_POST['state'] ?? '')),
            'postal_code' => trim((string) ($_POST['postal_code'] ?? '')),
            'country' => trim((string) ($_POST['country'] ?? '')),
            'tax_id' => trim((string) ($_POST['tax_id'] ?? '')),
            'currency' => strtoupper(trim((string) ($_POST['currency'] ?? 'USD'))),
            'quotation_prefix' => CompanyService::normalizePrefix((string) ($_POST['quotation_prefix'] ?? '')),
            'invoice_prefix' => CompanyService::normalizePrefix((string) ($_POST['invoice_prefix'] ?? '')),
            'receipt_prefix' => CompanyService::normalizePrefix((string) ($_POST['receipt_prefix'] ?? '')),
            'default_tax_rate' => trim((string) ($_POST['default_tax_rate'] ?? '0')),
            'default_due_days' => trim((string) ($_POST['default_due_days'] ?? '30')),
            'bank_details' => trim((string) ($_POST['bank_details'] ?? '')),
            'document_footer' => trim((string) ($_POST['document_footer'] ?? '')),
        ];

        $errors = [];
        $limits = [
            'name' => [2, 150, t('Company name')], 'legal_name' => [0, 180, t('Legal name')],
            'email' => [0, 190, t('Company email')], 'phone' => [0, 50, t('Phone number')],
            'website' => [0, 190, t('Website')], 'address' => [0, 255, t('Address')],
            'city' => [0, 100, t('City')], 'state' => [0, 100, t('State / region')],
            'postal_code' => [0, 30, t('Postal code')], 'country' => [0, 100, t('Country')],
            'tax_id' => [0, 80, t('Tax ID')], 'bank_details' => [0, 2000, t('Payment details')],
            'document_footer' => [0, 1000, t('Document footer')],
        ];
        foreach ($limits as $field => [$min, $max, $label]) {
            $length = mb_strlen($input[$field]);
            if ($length < $min || $length > $max) {
                $errors[$field] = $min > 0
                    ? t(':label must be between :min and :max characters.', ['label' => $label, 'min' => $min, 'max' => $max])
                    : t(':label must be no more than :max characters.', ['label' => $label, 'max' => $max]);
            }
        }
        if ($input['email'] !== '' && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = t('Enter a valid company email address.');
        }
        if (!array_key_exists($input['currency'], supported_currencies())) {
            $errors['currency'] = t('Choose a supported currency.');
        }
        foreach (['quotation_prefix', 'invoice_prefix', 'receipt_prefix'] as $prefixKey) {
            if (!preg_match('/^[A-Z0-9]{2,10}$/', $input[$prefixKey])) {
                $errors[$prefixKey] = t('Use 2–10 letters or numbers.');
            }
        }
        if (count(array_unique([$input['quotation_prefix'], $input['invoice_prefix'], $input['receipt_prefix']])) !== 3) {
            $errors['invoice_prefix'] = t('Each document type needs a different prefix.');
        }
        if (!is_numeric($input['default_tax_rate']) || (float) $input['default_tax_rate'] < 0 || (float) $input['default_tax_rate'] > 100) {
            $errors['default_tax_rate'] = t('Default tax rate must be between 0 and 100.');
        }
        if (!ctype_digit($input['default_due_days']) || (int) $input['default_due_days'] > 365) {
            $errors['default_due_days'] = t('Default due days must be a whole number between 0 and 365.');
        }

        if ($errors !== []) {
            flash_errors($errors, $input);
            redirect('/company');
        }

        $stmt = db()->prepare(
            'UPDATE companies SET
                name = :name, legal_name = :legal_name, email = :email, phone = :phone, website = :website,
                address = :address, city = :city, state = :state, postal_code = :postal_code, country = :country,
                tax_id = :tax_id, currency = :currency, quotation_prefix = :quotation_prefix,
                invoice_prefix = :invoice_prefix, receipt_prefix = :receipt_prefix,
                default_tax_rate = :default_tax_rate, default_due_days = :default_due_days,
                bank_details = :bank_details, document_footer = :document_footer, updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute([
            'name' => $input['name'],
            'legal_name' => $input['legal_name'] !== '' ? $input['legal_name'] : null,
            'email' => $input['email'] !== '' ? $input['email'] : null,
            'phone' => $input['phone'] !== '' ? $input['phone'] : null,
            'website' => $input['website'] !== '' ? $input['website'] : null,
            'address' => $input['address'] !== '' ? $input['address'] : null,
            'city' => $input['city'] !== '' ? $input['city'] : null,
            'state' => $input['state'] !== '' ? $input['state'] : null,
            'postal_code' => $input['postal_code'] !== '' ? $input['postal_code'] : null,
            'country' => $input['country'] !== '' ? $input['country'] : null,
            'tax_id' => $input['tax_id'] !== '' ? $input['tax_id'] : null,
            'currency' => $input['currency'],
            'quotation_prefix' => $input['quotation_prefix'],
            'invoice_prefix' => $input['invoice_prefix'],
            'receipt_prefix' => $input['receipt_prefix'],
            'default_tax_rate' => number_format((float) $input['default_tax_rate'], 2, '.', ''),
            'default_due_days' => (int) $input['default_due_days'],
            'bank_details' => $input['bank_details'] !== '' ? $input['bank_details'] : null,
            'document_footer' => $input['document_footer'] !== '' ? $input['document_footer'] : null,
            'updated_at' => now(),
            'id' => (int) $company['id'],
        ]);

        flash('success', t('Company settings saved.'));
        redirect('/company');
    }

    public function updateLogo(): void
    {
        $company = require_company_manager();

        $file = $_FILES['logo'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            flash('error', t('Choose a logo image to upload.'));
            redirect('/company#branding');
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $messages = [
                UPLOAD_ERR_INI_SIZE => t('The logo is larger than the server upload limit.'),
                UPLOAD_ERR_FORM_SIZE => t('The logo is too large.'),
                UPLOAD_ERR_PARTIAL => t('The upload did not complete. Please try again.'),
                UPLOAD_ERR_NO_TMP_DIR => t('The server has no temporary upload folder configured.'),
                UPLOAD_ERR_CANT_WRITE => t('The server could not save the uploaded file.'),
            ];
            flash('error', $messages[(int) $file['error']] ?? t('The logo upload failed.'));
            redirect('/company#branding');
        }
        $size = (int) ($file['size'] ?? 0);
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($size <= 0 || $size > 2 * 1024 * 1024) {
            flash('error', t('Logo must be a JPG, PNG or WebP image no larger than 2 MB.'));
            redirect('/company#branding');
        }
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            flash('error', t('The logo upload could not be verified. Please try again.'));
            redirect('/company#branding');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);
        $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extMap[$mime])) {
            flash('error', t('Logo must be a JPG, PNG or WebP image.'));
            redirect('/company#branding');
        }
        $info = @getimagesize($tmp);
        if ($info === false || ($info['mime'] ?? '') !== $mime) {
            flash('error', t('That file does not look like a valid image.'));
            redirect('/company#branding');
        }

        $dir = BASE_PATH . '/public/uploads/logos';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            flash('error', t('The upload folder is not writable.'));
            redirect('/company#branding');
        }

        $filename = 'company-' . (int) $company['id'] . '-' . bin2hex(random_bytes(8)) . '.' . $extMap[$mime];
        if (!move_uploaded_file($tmp, $dir . '/' . $filename)) {
            flash('error', t('We could not save the uploaded logo.'));
            redirect('/company#branding');
        }

        $oldPath = (string) ($company['logo_path'] ?? '');
        $stmt = db()->prepare('UPDATE companies SET logo_path = ?, updated_at = ? WHERE id = ?');
        $stmt->execute(['uploads/logos/' . $filename, now(), (int) $company['id']]);
        $this->deleteLogoFile($oldPath, (int) $company['id']);

        flash('success', t('Company logo updated.'));
        redirect('/company#branding');
    }

    public function removeLogo(): void
    {
        $company = require_company_manager();
        $oldPath = (string) ($company['logo_path'] ?? '');
        $stmt = db()->prepare('UPDATE companies SET logo_path = NULL, updated_at = ? WHERE id = ?');
        $stmt->execute([now(), (int) $company['id']]);
        $this->deleteLogoFile($oldPath, (int) $company['id']);
        flash('success', t('Company logo removed.'));
        redirect('/company#branding');
    }

    public function addMember(): void
    {
        $company = require_company();
        if (!is_company_owner()) {
            abort(403, 'Only the Company Registered account can manage team access.');
        }

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $role = (string) ($_POST['role'] ?? 'officer');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', t('Enter a valid email address for the team member.'));
            redirect('/company#team');
        }
        if (!in_array($role, ['admin', 'officer', 'viewer'], true)) {
            $role = 'officer';
        }

        $pdo = db();
        $stmt = $pdo->prepare('SELECT id, full_name, email_verified_at FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || $user['email_verified_at'] === null) {
            flash('error', t('No verified PowerDocs account uses :email. Ask them to sign up and verify their email first.', ['email' => $email]));
            redirect('/company#team');
        }

        if (CompanyService::membership((int) $company['id'], (int) $user['id'])) {
            flash('error', t(':name is already a member of this company.', ['name' => $user['full_name']]));
            redirect('/company#team');
        }

        $stmt = $pdo->prepare('INSERT INTO company_members (company_id, user_id, role, created_at) VALUES (?, ?, ?, ?)');
        $stmt->execute([(int) $company['id'], (int) $user['id'], $role, now()]);
        flash('success', t(':name now has :role access to :company.', ['name' => $user['full_name'], 'role' => role_label($role), 'company' => $company['name']]));
        redirect('/company#team');
    }

    public function removeMember(string $userId): void
    {
        $company = require_company();
        if (!is_company_owner()) {
            abort(403, 'Only the Company Registered account can manage team access.');
        }
        if (!ctype_digit($userId)) {
            abort(404);
        }
        $targetId = (int) $userId;
        $stmt = db()->prepare(
            'SELECT u.full_name, cm.role FROM company_members cm
             INNER JOIN users u ON u.id = cm.user_id
             WHERE cm.company_id = ? AND cm.user_id = ? LIMIT 1'
        );
        $stmt->execute([(int) $company['id'], $targetId]);
        $member = $stmt->fetch();
        if (!$member || $member['role'] === 'owner') {
            flash('error', t('The Company Registered account cannot be removed.'));
            redirect('/company#team');
        }

        $stmt = db()->prepare('DELETE FROM company_members WHERE company_id = ? AND user_id = ?');
        $stmt->execute([(int) $company['id'], $targetId]);
        flash('success', t(':name no longer has access to :company.', ['name' => $member['full_name'], 'company' => $company['name']]));
        redirect('/company#team');
    }

    private function deleteLogoFile(string $relativePath, int $companyId): void
    {
        if ($relativePath === '') {
            return;
        }
        $prefix = 'uploads/logos/company-' . $companyId . '-';
        if (!str_starts_with($relativePath, $prefix) || str_contains($relativePath, '..')) {
            return;
        }
        $file = BASE_PATH . '/public/' . $relativePath;
        if (is_file($file) && !@unlink($file)) {
            error_log('[PowerDocs] Could not delete logo file: ' . $file);
        }
    }
}
