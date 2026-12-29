<?php
declare(strict_types=1);

/**
 * Optional demo data for PowerDocs.
 *
 * Usage:
 *   C:\xampp\php\php.exe database\seed_demo.php
 *   C:\xampp\php\php.exe database\seed_demo.php --reset
 *
 * Creates a complete showcase workspace:
 *   - Demo Company (USD) with quotations, invoices, receipts and one account
 *     for every company role, owned by the Company Registered account.
 *   - Northwind Studio (USD) and Northwind Labs (EUR) for multi-company isolation.
 *   - A Platform Administrator account that can view every company's documents.
 *
 * Shared demo password: PowerDocs!2026
 * Run with --reset to rebuild all demo accounts and data.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this script from the command line.\n");
}

require_once __DIR__ . '/../app/bootstrap.php';

use App\Services\CompanyService;
use App\Services\DocumentService;

$reset = in_array('--reset', $argv ?? [], true);
$demoEmail = 'demo@powerdocs.local';
$demoPassword = 'PowerDocs!2026';
$platformAdminEmail = 'admin@powerdocs.local';
$administratorEmail = 'administrator@powerdocs.local';
$officerEmail = 'officer@powerdocs.local';
$readonlyEmail = 'readonly@powerdocs.local';
$reservedEmails = [$demoEmail, $platformAdminEmail, $administratorEmail, $officerEmail, $readonlyEmail];
$pdo = db();

$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$demoEmail]);
$existingId = $stmt->fetchColumn();

if ($existingId && !$reset) {
    fwrite(STDOUT, "Demo account already exists ({$demoEmail}).\nUse --reset to rebuild the demo workspaces, role accounts and sample documents.\n");
    exit(0);
}

if ($existingId) {
    $stmt = $pdo->prepare('SELECT company_id FROM company_members WHERE user_id = ?');
    $stmt->execute([(int) $existingId]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $companyId) {
        $pdo->prepare('DELETE FROM companies WHERE id = ?')->execute([(int) $companyId]);
    }
}

// Clear all reserved demo accounts (including a partial earlier seed) before rebuilding.
$placeholders = implode(',', array_fill(0, count($reservedEmails), '?'));
$pdo->prepare("DELETE FROM login_attempts WHERE email IN ({$placeholders})")->execute($reservedEmails);
$pdo->prepare("DELETE FROM users WHERE email IN ({$placeholders})")->execute($reservedEmails);
if ($existingId) {
    fwrite(STDOUT, "Previous demo data removed.\n");
}

$now = now();
$userId = 0;
$administratorUserId = 0;
$officerUserId = 0;
$readonlyUserId = 0;
$createDocument = null;
$addCustomer = null;
$configureCompany = null;
$recordPayment = static function (array $company, int $invoiceId, float $amount, string $paymentDate, array $options = []) use ($pdo, &$userId): int {
    $result = DocumentService::recordPayment($invoiceId, (int) $company['id'], $userId, $company, [
        'amount' => (string) $amount,
        'payment_date' => $paymentDate,
        'payment_method' => $options['method'] ?? 'bank_transfer',
        'payment_reference' => $options['reference'] ?? null,
        'notes' => $options['notes'] ?? null,
    ]);
    return (int) $result['id'];
};

try {
    $hash = password_hash($demoPassword, PASSWORD_DEFAULT);
    $addUser = static function (string $fullName, string $email, bool $isAdmin = false) use ($pdo, $hash, $now): int {
        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, email_verified_at, is_admin, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$fullName, $email, $hash, $now, $isAdmin ? 1 : 0, $now, $now]);
        return (int) $pdo->lastInsertId();
    };

    $userId = $addUser('Alex Morgan', $demoEmail);
    $addUser('Avery Systems', $platformAdminEmail, true);
    $administratorUserId = $addUser('Morgan Reyes', $administratorEmail);
    $officerUserId = $addUser('Jordan Patel', $officerEmail);
    $readonlyUserId = $addUser('Taylor Kim', $readonlyEmail);

    $addCustomer = static function (int $companyId, array $c) use ($pdo, $now): int {
        $stmt = $pdo->prepare(
            'INSERT INTO customers
                (company_id, name, contact_person, email, phone, billing_address, city, state, postal_code, country, tax_id, notes, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $companyId, $c['name'], $c['contact'] ?? null, $c['email'] ?? null, $c['phone'] ?? null,
            $c['address'] ?? null, $c['city'] ?? null, $c['state'] ?? null, $c['postal'] ?? null,
            $c['country'] ?? null, $c['tax_id'] ?? null, $c['notes'] ?? null, $now, $now,
        ]);
        return (int) $pdo->lastInsertId();
    };

    $configureCompany = static function (int $companyId, array $d) use ($pdo, $now): void {
        $stmt = $pdo->prepare(
            'UPDATE companies SET legal_name = :legal_name, email = :email, phone = :phone, website = :website,
                address = :address, city = :city, state = :state, postal_code = :postal_code, country = :country,
                tax_id = :tax_id, currency = :currency, quotation_prefix = :quotation_prefix,
                invoice_prefix = :invoice_prefix, receipt_prefix = :receipt_prefix,
                default_tax_rate = :default_tax_rate, default_due_days = :default_due_days,
                bank_details = :bank_details, document_footer = :document_footer, logo_path = :logo_path, updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute([
            'legal_name' => $d['legal_name'] ?? null,
            'email' => $d['email'] ?? null,
            'phone' => $d['phone'] ?? null,
            'website' => $d['website'] ?? null,
            'address' => $d['address'] ?? null,
            'city' => $d['city'] ?? null,
            'state' => $d['state'] ?? null,
            'postal_code' => $d['postal_code'] ?? null,
            'country' => $d['country'] ?? null,
            'tax_id' => $d['tax_id'] ?? null,
            'currency' => $d['currency'] ?? 'USD',
            'quotation_prefix' => $d['quotation_prefix'] ?? 'QUO',
            'invoice_prefix' => $d['invoice_prefix'] ?? 'INV',
            'receipt_prefix' => $d['receipt_prefix'] ?? 'REC',
            'default_tax_rate' => number_format((float) ($d['default_tax_rate'] ?? 0), 2, '.', ''),
            'default_due_days' => (int) ($d['default_due_days'] ?? 30),
            'bank_details' => $d['bank_details'] ?? null,
            'document_footer' => $d['document_footer'] ?? null,
            'logo_path' => $d['logo_path'] ?? null,
            'updated_at' => $now,
            'id' => $companyId,
        ]);
    };

    $createDocument = static function (array $company, string $type, int $customerId, string $issueDate, ?string $dueDate, string $status, array $items, float $discount = 0.0, array $options = []) use ($userId): int {
        $normalized = [];
        foreach ($items as $item) {
            $quantity = (float) $item[1];
            $unitPrice = (float) $item[2];
            $normalized[] = [
                'description' => (string) $item[0],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'tax_rate' => (float) ($item[3] ?? 0),
                'line_total' => round($quantity * $unitPrice, 2),
            ];
        }
        $totals = DocumentService::calculateTotals($normalized, $discount);
        $data = [
            'customer_id' => $customerId,
            'type' => $type,
            'status' => $status,
            'issue_date' => $issueDate,
            'due_date' => $dueDate,
            'currency' => (string) $company['currency'],
            'reference' => $options['reference'] ?? null,
            'discount' => $totals['discount'],
            'subtotal' => $totals['subtotal'],
            'tax_total' => $totals['tax_total'],
            'total' => $totals['total'],
            'payment_method' => $options['payment_method'] ?? null,
            'payment_reference' => $options['payment_reference'] ?? null,
            'notes' => $options['notes'] ?? null,
            'terms' => $options['terms'] ?? null,
            'items' => $normalized,
        ];
        return DocumentService::create($data, (int) $company['id'], $userId, $company);
    };

    // ---------------------------------------------------------------------
    // Company 1: Demo Company (USD) — showcase for every document type & role
    // ---------------------------------------------------------------------
    $logoDir = BASE_PATH . '/public/uploads/logos';
    if (!is_dir($logoDir)) {
        mkdir($logoDir, 0775, true);
    }

    $demoLogoRelative = 'uploads/logos/demo-company.svg';
    file_put_contents(BASE_PATH . '/public/' . $demoLogoRelative, <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="300" height="64" viewBox="0 0 300 64" role="img" aria-label="Demo Company">
  <defs>
    <linearGradient id="dc" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#0ea5e9"/>
      <stop offset="1" stop-color="#4338ca"/>
    </linearGradient>
  </defs>
  <rect x="2" y="6" width="52" height="52" rx="15" fill="url(#dc)"/>
  <path d="M19 21h7c7.2 0 11.5 4.4 11.5 11S33.2 43 26 43h-7z" fill="none" stroke="#ffffff" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
  <text x="68" y="34" font-family="Segoe UI, Arial, sans-serif" font-size="25" font-weight="700" fill="#101828" letter-spacing="-0.6">Demo Company</text>
  <text x="69" y="51" font-family="Segoe UI, Arial, sans-serif" font-size="10.2" font-weight="700" fill="#0ea5e9" letter-spacing="3.1">SHOWCASE WORKSPACE</text>
</svg>
SVG
    );

    $demoCompanyId = CompanyService::createCompany($userId, 'Demo Company', ['currency' => 'USD']);
    $configureCompany($demoCompanyId, [
        'legal_name' => 'Demo Company Ltd',
        'email' => 'hello@democompany.test',
        'phone' => '+1 (555) 010-2026',
        'website' => 'democompany.test',
        'address' => '100 Example Plaza',
        'city' => 'Austin',
        'state' => 'TX',
        'postal_code' => '78701',
        'country' => 'United States',
        'tax_id' => 'DEMO-2026-001',
        'currency' => 'USD',
        'quotation_prefix' => 'QUO',
        'invoice_prefix' => 'INV',
        'receipt_prefix' => 'REC',
        'default_tax_rate' => 10,
        'default_due_days' => 30,
        'bank_details' => "Demo Company Ltd\nFirst Example Bank · Account 0001 2345 6789\nRouting 110000000 · SWIFT DEMOUS33\nPlease include the invoice number with your payment.",
        'document_footer' => 'Demo Company · hello@democompany.test · Sample data for exploring PowerDocs.',
        'logo_path' => $demoLogoRelative,
    ]);
    $stmt = $pdo->prepare('SELECT * FROM companies WHERE id = ?');
    $stmt->execute([$demoCompanyId]);
    $demo = $stmt->fetch();

    $exampleCustomerId = $addCustomer($demoCompanyId, [
        'name' => 'Example Customer',
        'contact' => 'Jamie Example',
        'email' => 'customer@example.test',
        'phone' => '+1 (555) 010-3030',
        'address' => '1 Sample Street',
        'city' => 'Austin',
        'state' => 'TX',
        'postal' => '78701',
        'country' => 'United States',
        'tax_id' => 'DEMO-CUST-001',
        'notes' => 'Sample customer used by the Demo Company documents.',
    ]);

    // One verified account per company role, all attached to Demo Company.
    $stmt = $pdo->prepare('INSERT INTO company_members (company_id, user_id, role, created_at) VALUES (?, ?, ?, ?)');
    $stmt->execute([$demoCompanyId, $administratorUserId, 'admin', $now]);
    $stmt->execute([$demoCompanyId, $officerUserId, 'officer', $now]);
    $stmt->execute([$demoCompanyId, $readonlyUserId, 'viewer', $now]);

    // Quotation 1 → converted into the paid invoice (which issues receipt 1).
    $demoRetainerQuoteId = $createDocument($demo, 'quotation', $exampleCustomerId, add_days(today(), -6), add_days(today(), 8), 'sent', [
        ['Monthly consulting retainer', 1, 1500, 10],
        ['Support hours', 5, 100, 10],
    ], 0, [
        'reference' => 'DEMO-Q-1001',
        'notes' => 'Example quotation: a monthly consulting retainer with five support hours. This quotation is converted into the paid invoice.',
        'terms' => 'Quotation valid for 14 days. Convert to an invoice once accepted.',
    ]);

    // Quotation 2 — sent and awaiting a decision.
    $createDocument($demo, 'quotation', $exampleCustomerId, add_days(today(), -1), add_days(today(), 13), 'sent', [
        ['Discovery workshop', 1, 750, 10],
        ['Homepage design', 1, 1200, 10],
    ], 50, [
        'reference' => 'DEMO-Q-1002',
        'notes' => 'Example sent quotation: a website redesign with a discovery workshop and homepage design, including a $50 discount and 10% tax.',
        'terms' => 'Valid for 14 days. A 50% deposit is required to reserve project dates.',
    ]);

    // Quotation 3 — saved as a draft so officers can practise editing.
    $createDocument($demo, 'quotation', $exampleCustomerId, today(), add_days(today(), 14), 'draft', [
        ['Social media retainer · monthly', 1, 900, 10],
    ], 0, [
        'reference' => 'DEMO-Q-1003',
        'notes' => 'Example draft quotation: a monthly social media retainer. Drafts can still be edited.',
        'terms' => 'Draft terms can be changed before sending.',
    ]);

    // Invoice 1 — converted from quotation 1, sent and fully paid (receipt 1 is automatic).
    $demoPaidInvoiceId = DocumentService::convertQuoteToInvoice($demoRetainerQuoteId, $demoCompanyId, $userId, $demo);
    $pdo->prepare("UPDATE documents SET status = 'sent', reference = 'DEMO-INV-1001' WHERE id = ?")->execute([$demoPaidInvoiceId]);
    $stmt = $pdo->prepare('SELECT total FROM documents WHERE id = ?');
    $stmt->execute([$demoPaidInvoiceId]);
    $demoPaidTotal = (float) $stmt->fetchColumn();
    $recordPayment($demo, $demoPaidInvoiceId, $demoPaidTotal, today(), [
        'method' => 'bank_transfer',
        'reference' => 'DEMO-PAY-1001',
        'notes' => 'Example payment in full. A receipt was issued automatically.',
    ]);

    // Invoice 2 — sent, unpaid and deliberately overdue for the dashboard demo.
    $createDocument($demo, 'invoice', $exampleCustomerId, add_days(today(), -20), add_days(today(), -5), 'sent', [
        ['Annual support plan', 1, 2400, 10],
    ], 0, [
        'reference' => 'DEMO-INV-1002',
        'notes' => 'Example overdue invoice: an annual support plan that is sent, unpaid and past its due date.',
        'terms' => 'Payment is due on the date shown. This sample invoice is overdue on purpose.',
    ]);

    // Receipt 2 — a manual receipt, created without an invoice.
    $createDocument($demo, 'receipt', $exampleCustomerId, add_days(today(), -2), null, 'issued', [
        ['Project deposit · example receipt', 1, 600, 0],
    ], 0, [
        'payment_method' => 'credit_card',
        'payment_reference' => 'DEMO-CARD-2002',
        'notes' => 'Example manual receipt for a project deposit paid by credit card.',
    ]);

    // ---------------------------------------------------------------------
    // Company 2: Northwind Studio (USD) — a larger working workspace
    // ---------------------------------------------------------------------
    $logoRelative = 'uploads/logos/demo-northwind.svg';
    file_put_contents(BASE_PATH . '/public/' . $logoRelative, <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="260" height="64" viewBox="0 0 260 64" role="img" aria-label="Northwind Studio">
  <defs>
    <linearGradient id="nw" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#4f46e5"/>
      <stop offset="1" stop-color="#0f766e"/>
    </linearGradient>
  </defs>
  <rect x="2" y="6" width="52" height="52" rx="15" fill="url(#nw)"/>
  <path d="M18 43V21l20 22V21" fill="none" stroke="#ffffff" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
  <text x="68" y="34" font-family="Segoe UI, Arial, sans-serif" font-size="25" font-weight="700" fill="#101828" letter-spacing="-0.5">Northwind</text>
  <text x="69" y="51" font-family="Segoe UI, Arial, sans-serif" font-size="10.5" font-weight="700" fill="#4f46e5" letter-spacing="3.5">STUDIO</text>
</svg>
SVG
    );

    $studioId = CompanyService::createCompany($userId, 'Northwind Studio', ['currency' => 'USD']);
    $configureCompany($studioId, [
        'legal_name' => 'Northwind Studio LLC',
        'email' => 'hello@northwind.studio',
        'phone' => '+1 (503) 555-0142',
        'website' => 'northwind.studio',
        'address' => '128 Harbor Avenue, Suite 300',
        'city' => 'Portland',
        'state' => 'OR',
        'postal_code' => '97201',
        'country' => 'United States',
        'tax_id' => 'US-93-4820194',
        'currency' => 'USD',
        'quotation_prefix' => 'QUO',
        'invoice_prefix' => 'INV',
        'receipt_prefix' => 'REC',
        'default_tax_rate' => 0,
        'default_due_days' => 30,
        'bank_details' => "Northwind Studio LLC\nMeridian First Bank · Account 0042 8817 3001\nRouting 322271627 · SWIFT MERIUS33\nPlease include the invoice number with your payment.",
        'document_footer' => 'Thank you for working with Northwind Studio. Questions? hello@northwind.studio',
        'logo_path' => $logoRelative,
    ]);
    $stmt = $pdo->prepare('SELECT * FROM companies WHERE id = ?');
    $stmt->execute([$studioId]);
    $studio = $stmt->fetch();

    $asterId = $addCustomer($studioId, [
        'name' => 'Aster & Bloom', 'contact' => 'Priya Raman', 'email' => 'priya@asterbloom.co',
        'phone' => '+1 (503) 555-0188', 'address' => '77 Rosewood Lane', 'city' => 'Seattle',
        'state' => 'WA', 'postal' => '98101', 'country' => 'United States', 'tax_id' => 'AB-4410',
        'notes' => 'Prefers concise monthly status updates by email.',
    ]);
    $cascadeId = $addCustomer($studioId, [
        'name' => 'Cascade Coffee Roasters', 'contact' => 'Marcus Lee', 'email' => 'accounts@cascadecoffee.co',
        'phone' => '+1 (503) 555-0121', 'address' => '210 Alder Street', 'city' => 'Portland',
        'state' => 'OR', 'postal' => '97204', 'country' => 'United States', 'tax_id' => 'CC-2091',
    ]);
    $harborId = $addCustomer($studioId, [
        'name' => 'Harbor & Finch', 'contact' => 'Sofia Alvarez', 'email' => 'billing@harborfinch.co',
        'phone' => '+1 (206) 555-0190', 'address' => '500 Union Street', 'city' => 'Seattle',
        'state' => 'WA', 'postal' => '98101', 'country' => 'United States', 'tax_id' => 'HF-7730',
    ]);
    $lumenId = $addCustomer($studioId, [
        'name' => 'Lumen Health', 'contact' => 'Dr. Noah Bennett', 'email' => 'finance@lumenhealth.org',
        'phone' => '+1 (503) 555-0177', 'address' => '900 River Parkway', 'city' => 'Portland',
        'state' => 'OR', 'postal' => '97209', 'country' => 'United States', 'tax_id' => 'LH-1182',
    ]);

    $thisMonth = new DateTimeImmutable('first day of this month');
    $twoMonthsAgo = $thisMonth->modify('-2 months');
    $oneMonthAgo = $thisMonth->modify('-1 month');

    // 1) Open quotation · Aster & Bloom
    $quoteOpenId = $createDocument($studio, 'quotation', $asterId, add_days(today(), -2), add_days(today(), 12), 'sent', [
        ['Brand identity system', 1, 3200, 0],
        ['Brand guidelines workshop', 1, 850, 0],
    ], 0, [
        'reference' => 'AB-BRAND-2027',
        'notes' => 'A complete identity refresh for the spring collection launch, including a half-day workshop with your marketing team.',
        'terms' => 'This quotation is valid for 14 days. A 50% deposit is required to reserve project dates.',
    ]);

    // 2) Paid invoice from two months ago · Cascade Coffee Roasters
    $cascadeInvoiceId = $createDocument($studio, 'invoice', $cascadeId, $twoMonthsAgo->modify('+4 days')->format('Y-m-d'), $twoMonthsAgo->modify('+34 days')->format('Y-m-d'), 'sent', [
        ['Packaging design · seasonal blend', 1, 2400, 10],
        ['Illustration set · three labels', 3, 280, 10],
    ], 0, [
        'reference' => 'PO-CC-2291',
        'notes' => 'Packaging and illustration for the winter seasonal blend.',
        'terms' => 'Payment due within 30 days of the invoice date.',
    ]);
    $stmt = $pdo->prepare('SELECT total FROM documents WHERE id = ?');
    $stmt->execute([$cascadeInvoiceId]);
    $cascadeTotal = (float) $stmt->fetchColumn();
    $recordPayment($studio, $cascadeInvoiceId, $cascadeTotal, $twoMonthsAgo->modify('+16 days')->format('Y-m-d'), [
        'reference' => 'ACH-88421', 'notes' => 'Paid in full · thank you!',
    ]);

    // 3) Partially paid invoice from last month · Harbor & Finch (also overdue)
    $harborInvoiceId = $createDocument($studio, 'invoice', $harborId, $oneMonthAgo->modify('+6 days')->format('Y-m-d'), $oneMonthAgo->modify('+36 days')->format('Y-m-d'), 'sent', [
        ['Website redesign · discovery & UI', 1, 4800, 0],
        ['Front-end development', 12, 150, 0],
    ], 200, [
        'reference' => 'HF-WEB-112',
        'notes' => 'Phase one of the Harbor & Finch website redesign. Development hours cover the first twelve sprint days.',
        'terms' => 'Net 30. Late payments may incur a 1.5% monthly service charge.',
    ]);
    $stmt = $pdo->prepare('SELECT total FROM documents WHERE id = ?');
    $stmt->execute([$harborInvoiceId]);
    $harborTotal = (float) $stmt->fetchColumn();
    $recordPayment($studio, $harborInvoiceId, 3000, $oneMonthAgo->modify('+17 days')->format('Y-m-d'), [
        'method' => 'credit_card', 'reference' => 'CC-2011-884', 'notes' => 'First milestone payment received.',
    ]);

    // 4) Partially paid invoice this month · Aster & Bloom
    $asterInvoiceId = $createDocument($studio, 'invoice', $asterId, add_days(today(), -10), add_days(today(), 20), 'sent', [
        ['Campaign art direction', 1, 3200, 0],
        ['Social templates · set of five', 5, 180, 0],
    ], 150, [
        'reference' => 'AB-SPRING-AD',
        'notes' => 'Art direction and social templates for the spring campaign.',
        'terms' => 'Payment due within 30 days. Final files are released after the balance is settled.',
    ]);
    $stmt = $pdo->prepare('SELECT total FROM documents WHERE id = ?');
    $stmt->execute([$asterInvoiceId]);
    $asterTotal = (float) $stmt->fetchColumn();
    $recordPayment($studio, $asterInvoiceId, 2000, add_days(today(), -1), [
        'method' => 'bank_transfer', 'reference' => 'WIRE-55120', 'notes' => 'Retainer payment received.',
    ]);

    // 5) Overdue invoice this month · Lumen Health
    $lumenInvoiceId = $createDocument($studio, 'invoice', $lumenId, add_days(today(), -12), add_days(today(), -2), 'sent', [
        ['Brand strategy workshop', 1, 1800, 0],
        ['Messaging framework', 1, 950, 0],
        ['Stakeholder interview synthesis', 2, 225, 0],
    ], 0, [
        'reference' => 'LH-STRAT-04',
        'notes' => 'Strategy workshop, messaging framework and synthesis of stakeholder interviews.',
        'terms' => 'Payment due within 10 days of the invoice date.',
    ]);

    // 6) Small paid invoice this month · Cascade Coffee Roasters
    $cascadeSmallInvoiceId = $createDocument($studio, 'invoice', $cascadeId, add_days(today(), -6), add_days(today(), 9), 'sent', [
        ['Holiday campaign assets', 1, 1200, 0],
    ], 0, [
        'reference' => 'PO-CC-2387',
        'notes' => 'Social and email assets for the holiday campaign.',
        'terms' => 'Payment due within 15 days.',
    ]);
    $stmt = $pdo->prepare('SELECT total FROM documents WHERE id = ?');
    $stmt->execute([$cascadeSmallInvoiceId]);
    $cascadeSmallTotal = (float) $stmt->fetchColumn();
    $recordPayment($studio, $cascadeSmallInvoiceId, $cascadeSmallTotal, add_days(today(), -2), [
        'method' => 'bank_transfer', 'reference' => 'ACH-90114', 'notes' => 'Paid in full.',
    ]);

    // 7) Quotation converted to an invoice this month · Harbor & Finch
    $quoteForConvertId = $createDocument($studio, 'quotation', $harborId, add_days(today(), -3), add_days(today(), 11), 'sent', [
        ['Patient portal UX audit', 6, 180, 0],
        ['Design sprint facilitation', 1, 1450, 0],
    ], 100, [
        'reference' => 'HF-PORTAL-2027',
        'notes' => 'A six-day UX audit and a two-day design sprint for the new patient portal.',
        'terms' => 'Quotation valid for 14 days. Scheduling begins once accepted.',
    ]);
    $portalInvoiceId = DocumentService::convertQuoteToInvoice($quoteForConvertId, $studioId, $userId, $studio);
    $pdo->prepare("UPDATE documents SET status = 'sent', reference = 'HF-PORTAL-PO' WHERE id = ?")->execute([$portalInvoiceId]);

    // 8) Another open quotation · Cascade Coffee Roasters
    $createDocument($studio, 'quotation', $cascadeId, today(), add_days(today(), 14), 'sent', [
        ['E-commerce packaging refresh', 1, 1750, 0],
        ['Print production coordination', 4, 140, 0],
    ], 50, [
        'reference' => 'CC-PACK-2027',
        'notes' => 'Packaging refresh for the spring single-origin range, including print coordination.',
        'terms' => 'Quotation valid for 14 days.',
    ]);

    // 9) A manual receipt this month · Aster & Bloom
    $createDocument($studio, 'receipt', $asterId, add_days(today(), -4), null, 'issued', [
        ['Stock photography license · one image', 1, 420, 0],
    ], 0, [
        'payment_method' => 'credit_card',
        'payment_reference' => 'CC-8821',
        'notes' => 'Paid in full at booking. License covers digital and print use for twelve months.',
    ]);

    // ---------------------------------------------------------------------
    // Company 3: Northwind Labs (EUR) — demonstrates multi-company isolation
    // ---------------------------------------------------------------------
    $labsId = CompanyService::createCompany($userId, 'Northwind Labs', ['currency' => 'EUR']);
    $configureCompany($labsId, [
        'legal_name' => 'Northwind Labs SAS',
        'email' => 'bonjour@northwindlabs.eu',
        'phone' => '+33 1 84 80 12 40',
        'website' => 'northwindlabs.eu',
        'address' => '18 Rue de la Paix',
        'city' => 'Paris',
        'state' => 'Île-de-France',
        'postal_code' => '75002',
        'country' => 'France',
        'tax_id' => 'FR-42-918273645',
        'currency' => 'EUR',
        'quotation_prefix' => 'LAB-Q',
        'invoice_prefix' => 'LAB-I',
        'receipt_prefix' => 'LAB-R',
        'default_tax_rate' => 20,
        'default_due_days' => 21,
        'bank_details' => "Northwind Labs SAS\nBanque Lumière · IBAN FR76 3000 6000 0112 3456 7890 189\nPlease reference the invoice number on your transfer.",
        'document_footer' => 'Merci — Northwind Labs SAS · bonjour@northwindlabs.eu',
    ]);
    $stmt = $pdo->prepare('SELECT * FROM companies WHERE id = ?');
    $stmt->execute([$labsId]);
    $labs = $stmt->fetch();
    $luneId = $addCustomer($labsId, [
        'name' => 'Atelier Lune', 'contact' => 'Camille Laurent', 'email' => 'camille@atelierlune.fr',
        'phone' => '+33 1 42 68 19 20', 'address' => '6 Passage du Chantier', 'city' => 'Paris',
        'state' => 'Île-de-France', 'postal' => '75012', 'country' => 'France', 'tax_id' => 'FR-88-192837465',
    ]);
    $createDocument($labs, 'quotation', $luneId, today(), add_days(today(), 14), 'draft', [
        ['Research & discovery sprint', 1, 2800, 20],
    ], 0, [
        'reference' => 'LUNE-RD-01',
        'notes' => 'Two-week research and discovery sprint, including interviews and an opportunity map.',
        'terms' => "Quotation valable 14 jours. Acompte de 40 % à la signature.",
    ]);

} catch (Throwable $e) {
    fwrite(STDERR, 'Demo seed failed: ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n");
    exit(1);
}

$countDocuments = static function (int $companyId) use ($pdo): array {
    $counts = [];
    $stmt = $pdo->prepare('SELECT type, COUNT(*) AS total FROM documents WHERE company_id = ? GROUP BY type');
    $stmt->execute([$companyId]);
    foreach ($stmt->fetchAll() as $row) {
        $counts[(string) $row['type']] = (int) $row['total'];
    }
    return $counts;
};
$demoCounts = $countDocuments($demoCompanyId);
$studioCounts = $countDocuments($studioId);

fwrite(STDOUT, "Demo workspace created.\n");
fwrite(STDOUT, "  Company Registered: {$demoEmail} / {$demoPassword}\n");
fwrite(STDOUT, "    Companies: Demo Company (USD), Northwind Studio (USD), Northwind Labs (EUR)\n");
fwrite(STDOUT, '    Demo Company documents: ' . json_encode($demoCounts) . "\n");
fwrite(STDOUT, '    Northwind Studio documents: ' . json_encode($studioCounts) . "\n");
fwrite(STDOUT, "  Demo Company team (password {$demoPassword}):\n");
fwrite(STDOUT, "    Administrator:   {$administratorEmail} (Morgan Reyes)\n");
fwrite(STDOUT, "    Officer:         {$officerEmail} (Jordan Patel)\n");
fwrite(STDOUT, "    Read-only user:  {$readonlyEmail} (Taylor Kim)\n");
fwrite(STDOUT, "  Platform Administrator (all company documents, read-only): {$platformAdminEmail} / {$demoPassword}\n");
fwrite(STDOUT, "Sign in and open the dashboard to explore.\n");
exit(0);
