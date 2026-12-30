<?php
declare(strict_types=1);

/**
 * End-to-end HTTP smoke test for PowerDocs.
 *
 * Usage (with the app running on the PHP development server):
 *   C:\xampp\php\php.exe tests\smoke.php http://127.0.0.1:8080
 *
 * This test requires MAIL_DRIVER=log and APP_ENV=local, because it reads the
 * development verification code from the verification page (and the .eml log).
 * It creates a unique throw-away account and removes all of its data afterwards.
 */

require_once __DIR__ . '/../app/bootstrap.php';

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8080', '/');
$cookieFile = tempnam(sys_get_temp_dir(), 'powerdocs_cookie_');
$mainCookieFile = $cookieFile;
$runId = bin2hex(random_bytes(4));
$email = 'smoke.' . $runId . '@powerdocs.test';
$password = 'SmokeTest!2026';
$companyName = 'Smoke Studio ' . $runId;
$checks = 0;
$failures = [];
$userId = null;
$teammateId = null;
$logoFile = null;
$extraUserIds = [];
$extraCookieFiles = [];
$createdAt = now();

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

/**
 * @return array{status:int,headers:string,body:string,location:?string,url:string}
 */
function http_request(string $method, string $url, array $data = [], bool $useCookies = true, bool $follow = true): array
{
    global $cookieFile;
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => $follow,
        CURLOPT_MAXREDIRS => 12,
        CURLOPT_TIMEOUT => 40,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_USERAGENT => 'PowerDocsSmokeTest/1.0',
    ]);
    if ($useCookies) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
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
    $location = null;
    if (preg_match('/^Location:\s*(.+)$/mi', $headers, $m)) {
        $location = trim($m[1]);
    }
    curl_close($ch);
    return [
        'status' => (int) $info['http_code'],
        'headers' => $headers,
        'body' => $body,
        'location' => $location,
        'url' => (string) $info['url'],
    ];
}

function post_form(string $path, array $data, string $csrfFromBody): array
{
    global $base;
    if (!preg_match('/name="_token"\s+value="([a-f0-9]+)"/', $csrfFromBody, $m)) {
        throw new RuntimeException('Could not find a CSRF token in the page for POST ' . $path);
    }
    $data['_token'] = $m[1];
    return http_request('POST', $base . $path, $data);
}

function http_upload(string $url, array $fields, string $fileField, string $filePath): array
{
    global $cookieFile;
    $ch = curl_init();
    $fields[$fileField] = new CURLFile($filePath, 'image/png', 'smoke-logo.png');
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 12,
        CURLOPT_TIMEOUT => 40,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_USERAGENT => 'PowerDocsSmokeTest/1.0',
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $fields,
    ]);
    $raw = curl_exec($ch);
    if ($raw === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('HTTP upload failed: ' . $error);
    }
    $info = curl_getinfo($ch);
    $headerSize = (int) $info['header_size'];
    $headers = substr($raw, 0, $headerSize);
    $body = substr($raw, $headerSize);
    $location = null;
    if (preg_match('/^Location:\s*(.+)$/mi', $headers, $m)) {
        $location = trim($m[1]);
    }
    curl_close($ch);
    return [
        'status' => (int) $info['http_code'],
        'headers' => $headers,
        'body' => $body,
        'location' => $location,
        'url' => (string) $info['url'],
    ];
}

function write_test_png(string $path): void
{
    $chunk = static function (string $type, string $data): string {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    };
    $ihdr = pack('N', 1) . pack('N', 1) . "\x08\x06\x00\x00\x00";
    $idat = gzcompress("\x00\xff\xff\xff\x00");
    file_put_contents($path, "\x89PNG\r\n\x1a\n" . $chunk('IHDR', $ihdr) . $chunk('IDAT', $idat) . $chunk('IEND', ''));
}

function token_from(string $body, string $context = ''): string
{
    if (!preg_match('/name="_token"\s+value="([a-f0-9]+)"/', $body, $m)) {
        throw new RuntimeException('Could not find a CSRF token' . ($context !== '' ? ' on ' . $context : ''));
    }
    return $m[1];
}

function document_path_id(string $url): int
{
    if (!preg_match('#/documents/(\d+)(?:[/?]|$)#', $url, $m)) {
        throw new RuntimeException('Could not read a document id from URL: ' . $url);
    }
    return (int) $m[1];
}

$pdo = db();

try {
    fwrite(STDOUT, "PowerDocs smoke test against {$base}\n");
    fwrite(STDOUT, "Throw-away account: {$email}\n\n");

    if (!is_dev_mail()) {
        throw new RuntimeException('This smoke test needs APP_ENV=local and MAIL_DRIVER=log so it can read the development verification code.');
    }

    // 1. Signup form ---------------------------------------------------------
    $signupPage = http_request('GET', $base . '/signup');
    check($signupPage['status'] === 200 && str_contains($signupPage['body'], 'Create your workspace'), 'Signup page renders');
    check(str_contains($signupPage['headers'], 'X-Content-Security-Policy') === false, 'Signup response is plain HTTP');
    check(stripos($signupPage['headers'], 'Content-Security-Policy:') !== false, 'Security headers are present');

    $result = post_form('/signup', [
        'full_name' => 'Smoke Tester',
        'email' => $email,
        'company_name' => $companyName,
        'password' => $password,
        'password_confirmation' => $password,
    ], $signupPage['body']);
    check($result['status'] === 200 && str_ends_with($result['url'], '/verify'), 'Signup redirects to verification page', 'status=' . $result['status'] . ' url=' . $result['url']);
    check(str_contains($result['body'], 'Check your inbox') && str_contains($result['body'], $email), 'Verification page names the email address');
    preg_match('/data-fill-code="(\d{6})"/', $result['body'], $codeMatch);
    $code = $codeMatch[1] ?? '';
    check((bool) preg_match('/^\d{6}$/', $code), 'Development verification code is displayed');
    check(count(glob(BASE_PATH . '/storage/mail/*' . preg_replace('/[^a-z0-9]+/i', '-', $email) . '*.eml') ?: []) >= 1, 'Verification email is written to the log mail driver');

    $stmt = $pdo->prepare('SELECT id, email_verified_at, verification_code_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $userRow = $stmt->fetch();
    need((bool) $userRow, 'Unverified user exists in the database');
    $userId = (int) $userRow['id'];
    check($userRow['email_verified_at'] === null, 'New user is unverified before code entry');
    check(!hash_equals((string) $userRow['verification_code_hash'], $code), 'Verification code is stored hashed, not in plain text');

    // 2. Protected route before verification ---------------------------------
    $protected = http_request('GET', $base . '/dashboard');
    check(str_ends_with($protected['url'], '/login'), 'Unverified account cannot open the dashboard');

    // 3. Wrong code ----------------------------------------------------------
    $wrongCode = $code === '000000' ? '111111' : '000000';
    $wrong = post_form('/verify', ['code' => $wrongCode], $result['body']);
    check($wrong['status'] === 200 && str_ends_with($wrong['url'], '/verify'), 'Wrong code returns to the verification page');
    check(str_contains($wrong['body'], 'not correct'), 'Wrong code shows a helpful error');
    $stillProtected = http_request('GET', $base . '/dashboard');
    check(str_ends_with($stillProtected['url'], '/login'), 'Wrong code does not activate the account');

    // 4. Correct code --------------------------------------------------------
    $verified = post_form('/verify', ['code' => $code], $wrong['body']);
    need($verified['status'] === 200 && str_contains($verified['body'], 'Dashboard'), 'Correct code activates the account and opens the dashboard', 'status=' . $verified['status'] . ' url=' . $verified['url']);
    check(str_contains($verified['body'], $companyName), 'First company workspace is created on verification');
    check(str_contains($verified['body'], 'Outstanding'), 'Dashboard widgets render');
    $stmt = $pdo->prepare('SELECT email_verified_at, verification_code_hash, pending_company_name FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $verifiedRow = $stmt->fetch();
    check($verifiedRow['email_verified_at'] !== null && $verifiedRow['verification_code_hash'] === null, 'Verified user record clears the code and sets verified timestamp');

    $stmt = $pdo->prepare('SELECT c.id FROM companies c JOIN company_members cm ON cm.company_id = c.id WHERE cm.user_id = ? ORDER BY c.id');
    $stmt->execute([$userId]);
    $companyIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    need(count($companyIds) === 1, 'One company membership exists after verification');
    $firstCompanyId = $companyIds[0];

    // 5. Customer ------------------------------------------------------------
    $customerForm = http_request('GET', $base . '/customers/create');
    check($customerForm['status'] === 200 && str_contains($customerForm['body'], 'Add customer'), 'Customer form renders');
    $customerSaved = post_form('/customers', [
        'name' => 'Northwind Test Co',
        'contact_person' => 'Jamie Chen',
        'email' => 'billing@northwind.test',
        'phone' => '+1 555 010 2000',
        'billing_address' => '42 Harbour Street',
        'city' => 'Portland',
        'state' => 'OR',
        'postal_code' => '97201',
        'country' => 'United States',
        'tax_id' => 'NW-12345',
        'notes' => 'Smoke test customer',
    ], $customerForm['body']);
    check($customerSaved['status'] === 200 && str_ends_with($customerSaved['url'], '/customers'), 'Customer is saved and listed');
    check(str_contains($customerSaved['body'], 'Northwind Test Co'), 'Customer appears in the customer list');
    preg_match('#/customers/(\d+)/edit#', $customerSaved['body'], $customerMatch);
    need(isset($customerMatch[1]), 'Customer id can be read from the list');
    $customerId = (int) $customerMatch[1];
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE id = ? AND company_id = ?');
    $stmt->execute([$customerId, $firstCompanyId]);
    check((int) $stmt->fetchColumn() === 1, 'Customer is scoped to the company');

    // 6. Quotation -----------------------------------------------------------
    $documentPeriod = date('Y-m');
    $quoteForm = http_request('GET', $base . '/documents/create?type=quotation');
    check($quoteForm['status'] === 200 && str_contains($quoteForm['body'], 'New quotation'), 'Quotation form renders');
    $quotePayload = [
        'type' => 'quotation',
        'customer_id' => $customerId,
        'issue_date' => today(),
        'due_date' => add_days(today(), 14),
        'status' => 'sent',
        'reference' => 'SMOKE-Q1',
        'currency' => 'USD',
        'discount' => '50',
        'description' => ['Brand identity design', 'Landing page'],
        'quantity' => ['2', '1'],
        'unit_price' => ['500', '250'],
        'tax_rate' => ['10', '0'],
        'notes' => 'Smoke test quotation',
        'terms' => 'Valid for 14 days.',
    ];
    $quoteSaved = post_form('/documents', $quotePayload, $quoteForm['body']);
    need($quoteSaved['status'] === 200 && preg_match('#/documents/\d+$#', $quoteSaved['url']) === 1, 'Quotation is created and redirected to its page', 'status=' . $quoteSaved['status'] . ' url=' . $quoteSaved['url']);
    $quoteId = document_path_id($quoteSaved['url']);
    preg_match('/(QUO-\d{4}-\d{2}-\d{3})/', $quoteSaved['body'], $quoteNumberMatch);
    $quoteNumber = $quoteNumberMatch[1] ?? '';
    check((bool) preg_match('/^QUO-' . preg_quote($documentPeriod, '/') . '-001$/', $quoteNumber), 'Quotation gets an automatic company/month sequence number', $quoteNumber);
    check(str_contains($quoteSaved['body'], 'Brand identity design') && str_contains($quoteSaved['body'], 'Landing page'), 'Quotation line items are displayed');
    check(str_contains($quoteSaved['body'], '1,300.00'), 'Server calculates subtotal, tax and discount (total $1,300.00)');
    $stmt = $pdo->prepare('SELECT status, subtotal, tax_total, discount, total, currency FROM documents WHERE id = ?');
    $stmt->execute([$quoteId]);
    $quoteRow = $stmt->fetch();
    check(abs((float) $quoteRow['subtotal'] - 1250.0) < 0.001 && abs((float) $quoteRow['tax_total'] - 100.0) < 0.001 && abs((float) $quoteRow['total'] - 1300.0) < 0.001, 'Persisted quotation totals match server-side calculation');

    // 7. Convert quote to invoice -------------------------------------------
    $convert = post_form('/documents/' . $quoteId . '/convert', [], $quoteSaved['body']);
    need($convert['status'] === 200 && preg_match('#/documents/\d+$#', $convert['url']) === 1 && document_path_id($convert['url']) !== $quoteId, 'Quotation converts to a new invoice', 'url=' . $convert['url']);
    $invoiceId = document_path_id($convert['url']);
    preg_match('/(INV-\d{4}-\d{2}-\d{3})/', $convert['body'], $invoiceNumberMatch);
    $invoiceNumber = $invoiceNumberMatch[1] ?? '';
    check((bool) preg_match('/^INV-' . preg_quote($documentPeriod, '/') . '-001$/', $invoiceNumber), 'Converted invoice gets its own automatic monthly number', $invoiceNumber);
    check(str_contains($convert['body'], $quoteNumber) && str_contains($convert['body'], 'Created from'), 'Invoice links back to its source quotation');
    check(str_contains($convert['body'], '1,300.00') && str_contains($convert['body'], 'Landing page'), 'Invoice copies line items and totals from the quotation');
    check((int) $pdo->query('SELECT COUNT(*) FROM document_items WHERE document_id = ' . $invoiceId)->fetchColumn() === 2, 'Converted invoice has both copied line items');
    $stmt = $pdo->prepare('SELECT source_document_id, status, total FROM documents WHERE id = ?');
    $stmt->execute([$invoiceId]);
    $invoiceRow = $stmt->fetch();
    check((int) $invoiceRow['source_document_id'] === $quoteId && $invoiceRow['status'] === 'draft', 'Converted invoice is linked and starts as draft');

    $quoteAfter = http_request('GET', $base . '/documents/' . $quoteId);
    check($quoteAfter['status'] === 200 && str_contains($quoteAfter['body'], 'View invoice'), 'Converted quotation offers a link to its invoice');
    check(!str_contains($quoteAfter['body'], 'Convert to invoice'), 'Converted quotation cannot be converted a second time from the UI');
    $stmt = $pdo->prepare('SELECT status FROM documents WHERE id = ?');
    $stmt->execute([$quoteId]);
    check($stmt->fetchColumn() === 'accepted', 'Quotation is marked accepted after conversion');

    // 8. Edit invoice and mark it sent --------------------------------------
    $invoiceEdit = http_request('GET', $base . '/documents/' . $invoiceId . '/edit');
    check($invoiceEdit['status'] === 200 && str_contains($invoiceEdit['body'], 'Edit ' . $invoiceNumber), 'Invoice edit form renders');
    $invoicePayload = $quotePayload;
    $invoicePayload['type'] = 'invoice';
    $invoicePayload['status'] = 'sent';
    $invoicePayload['due_date'] = add_days(today(), 30);
    $invoicePayload['reference'] = 'PO-SMOKE-42';
    $invoiceSaved = post_form('/documents/' . $invoiceId, $invoicePayload, $invoiceEdit['body']);
    check($invoiceSaved['status'] === 200 && str_ends_with($invoiceSaved['url'], '/documents/' . $invoiceId), 'Invoice is updated and returns to its page');
    check(str_contains($invoiceSaved['body'], 'PO-SMOKE-42') && str_contains($invoiceSaved['body'], 'Sent'), 'Updated invoice shows new reference and Sent status');
    check(str_contains($invoiceSaved['body'], 'Record payment'), 'Sent invoice offers the payment action');

    // 9. Partial payment -> receipt 1 ----------------------------------------
    $partial = post_form('/documents/' . $invoiceId . '/payment', [
        'amount' => '500',
        'payment_date' => today(),
        'payment_method' => 'bank_transfer',
        'payment_reference' => 'TXN-001',
        'notes' => 'First installment',
    ], $invoiceSaved['body']);
    need($partial['status'] === 200 && preg_match('#/documents/\d+$#', $partial['url']) === 1 && document_path_id($partial['url']) !== $invoiceId, 'Partial payment redirects to its new receipt', 'url=' . $partial['url']);
    $receipt1Id = document_path_id($partial['url']);
    preg_match('/(REC-\d{4}-\d{2}-\d{3})/', $partial['body'], $receipt1NumberMatch);
    $receipt1Number = $receipt1NumberMatch[1] ?? '';
    check((bool) preg_match('/^REC-' . preg_quote($documentPeriod, '/') . '-001$/', $receipt1Number), 'First receipt gets an automatic monthly receipt number', $receipt1Number);
    check(str_contains($partial['body'], 'Payment received against ' . $invoiceNumber), 'Receipt line item references the invoice');
    check(str_contains($partial['body'], 'Bank transfer') && str_contains($partial['body'], 'TXN-001'), 'Receipt captures payment method, reference and note');
    $stmt = $pdo->prepare('SELECT type, status, source_document_id, total, issue_date FROM documents WHERE id = ?');
    $stmt->execute([$receipt1Id]);
    $receipt1Row = $stmt->fetch();
    check($receipt1Row['type'] === 'receipt' && $receipt1Row['status'] === 'issued' && (int) $receipt1Row['source_document_id'] === $invoiceId && abs((float) $receipt1Row['total'] - 500.0) < 0.001, 'Partial receipt is stored as an issued, linked document');
    check($receipt1Row['issue_date'] === today(), 'Receipt uses the payment date');

    $invoicePartial = http_request('GET', $base . '/documents/' . $invoiceId);
    check($invoicePartial['status'] === 200 && str_contains($invoicePartial['body'], 'Partially paid'), 'Invoice becomes Partially paid after first payment');
    check(str_contains($invoicePartial['body'], '800.00') && str_contains($invoicePartial['body'], '500.00'), 'Invoice shows updated paid total and remaining balance');

    // 10. Remaining payment -> receipt 2 and Paid status ---------------------
    $remaining = post_form('/documents/' . $invoiceId . '/payment', [
        'amount' => '800',
        'payment_date' => today(),
        'payment_method' => 'credit_card',
        'payment_reference' => 'TXN-002',
        'notes' => 'Final balance',
    ], $invoicePartial['body']);
    need($remaining['status'] === 200 && preg_match('#/documents/\d+$#', $remaining['url']) === 1, 'Remaining balance redirects to a second receipt', 'url=' . $remaining['url']);
    $receipt2Id = document_path_id($remaining['url']);
    preg_match('/(REC-\d{4}-\d{2}-\d{3})/', $remaining['body'], $receipt2NumberMatch);
    $receipt2Number = $receipt2NumberMatch[1] ?? '';
    check((bool) preg_match('/^REC-' . preg_quote($documentPeriod, '/') . '-002$/', $receipt2Number), 'Second receipt increments the monthly receipt sequence', $receipt2Number);
    check(str_contains($remaining['body'], 'Credit card') && str_contains($remaining['body'], '800.00'), 'Second receipt shows its own amount and method');

    $invoicePaid = http_request('GET', $base . '/documents/' . $invoiceId);
    check(str_contains($invoicePaid['body'], 'badge-green">Paid') || (str_contains($invoicePaid['body'], 'Paid') && str_contains($invoicePaid['body'], 'fully paid')), 'Invoice becomes Paid after full payment');
    check(str_contains($invoicePaid['body'], $receipt1Number) && str_contains($invoicePaid['body'], $receipt2Number), 'Invoice lists both linked receipts');
    check(str_contains($invoicePaid['body'], 'Balance due') && str_contains($invoicePaid['body'], '0.00'), 'Invoice balance is zero when fully paid');
    $stmt = $pdo->prepare('SELECT status, amount_paid, total FROM documents WHERE id = ?');
    $stmt->execute([$invoiceId]);
    $paidRow = $stmt->fetch();
    check($paidRow['status'] === 'paid' && abs((float) $paidRow['amount_paid'] - 1300.0) < 0.001, 'Invoice paid amount and status are persisted correctly');

    $stmt = $pdo->prepare('SELECT COUNT(*), COALESCE(SUM(total), 0) FROM documents WHERE source_document_id = ? AND type = "receipt"');
    $stmt->execute([$invoiceId]);
    $receiptSummary = $stmt->fetch(PDO::FETCH_NUM);
    check((int) $receiptSummary[0] === 2 && abs((float) $receiptSummary[1] - 1300.0) < 0.001, 'Receipts linked to the invoice sum to the invoice total');

    // 11. Overpayment and edit/delete guards ---------------------------------
    $overpay = post_form('/documents/' . $invoiceId . '/payment', [
        'amount' => '1',
        'payment_date' => today(),
        'payment_method' => 'cash',
    ], $invoicePaid['body']);
    check($overpay['status'] === 200 && str_contains($overpay['body'], 'no outstanding balance'), 'Paid invoice rejects further payments');
    $invoiceEditAgain = http_request('GET', $base . '/documents/' . $invoiceId . '/edit');
    check($invoiceEditAgain['status'] === 200 && str_ends_with($invoiceEditAgain['url'], '/documents/' . $invoiceId) && str_contains($invoiceEditAgain['body'], 'can no longer be edited'), 'Invoices with payments cannot be edited');
    $receiptEdit = http_request('GET', $base . '/documents/' . $receipt1Id . '/edit');
    check(str_contains($receiptEdit['body'], 'can no longer be edited'), 'Receipts generated from payments cannot be edited');
    $receiptDelete = post_form('/documents/' . $receipt1Id . '/delete', [], $receiptEdit['body']);
    check($receiptDelete['status'] === 200 && str_contains($receiptDelete['body'], 'cannot be deleted'), 'Payment receipts cannot be deleted');

    // 12. Public share link ---------------------------------------------------
    $share = post_form('/documents/' . $invoiceId . '/share', [], $invoicePaid['body']);
    check($share['status'] === 200 && str_contains($share['body'], '/share/'), 'Public share link is created');
    preg_match('/value="(https?:\/\/[^"]+\/share\/[a-f0-9]{48})"/', $share['body'], $shareMatch);
    $shareUrl = $shareMatch[1] ?? '';
    need($shareUrl !== '', 'Share URL can be read from the document page');
    $public = http_request('GET', $shareUrl, [], false);
    check($public['status'] === 200 && str_contains($public['body'], $invoiceNumber) && str_contains($public['body'], $companyName), 'Public link renders the document without signing in');
    check(str_contains($public['body'], 'Shared document') && str_contains($public['body'], 'Print / Save PDF'), 'Public view has print/PDF controls');
    check(!str_contains($public['body'], 'Record payment') && !str_contains($public['body'], 'Delete document'), 'Public view is read-only');
    $revoke = post_form('/documents/' . $invoiceId . '/share/revoke', [], $share['body']);
    check($revoke['status'] === 200 && !str_contains($revoke['body'], '/share/' . substr($shareUrl, strrpos($shareUrl, '/') + 1)), 'Share link is revoked from the document');
    $publicAfter = http_request('GET', $shareUrl, [], false);
    check($publicAfter['status'] === 404, 'Revoked public link returns 404');

    // 12b. Company settings, logo upload and team access ---------------------
    $settingsPage = http_request('GET', $base . '/company');
    check($settingsPage['status'] === 200 && str_contains($settingsPage['body'], 'Company settings'), 'Company settings page renders');
    $settingsSaved = post_form('/company', [
        'name' => $companyName,
        'legal_name' => 'Smoke Studio LLC',
        'email' => 'billing@smokestudio.test',
        'phone' => '+1 555 010 3000',
        'website' => 'smokestudio.test',
        'address' => '10 Test Avenue',
        'city' => 'Portland',
        'state' => 'OR',
        'postal_code' => '97201',
        'country' => 'United States',
        'tax_id' => 'SMOKE-99',
        'currency' => 'USD',
        'quotation_prefix' => 'SQT',
        'invoice_prefix' => 'SIN',
        'receipt_prefix' => 'SRC',
        'default_tax_rate' => '7.50',
        'default_due_days' => '12',
        'bank_details' => "Smoke Test Bank\nAccount 12345678",
        'document_footer' => 'Smoke test footer.',
    ], $settingsPage['body']);
    check($settingsSaved['status'] === 200 && str_ends_with($settingsSaved['url'], '/company'), 'Company settings save returns to the settings page');
    $stmt = $pdo->prepare(
        'SELECT legal_name, quotation_prefix, invoice_prefix, receipt_prefix, default_tax_rate, default_due_days, bank_details, document_footer
         FROM companies WHERE id = ?'
    );
    $stmt->execute([$firstCompanyId]);
    $settingsRow = $stmt->fetch();
    check(
        $settingsRow['legal_name'] === 'Smoke Studio LLC'
        && $settingsRow['quotation_prefix'] === 'SQT'
        && $settingsRow['invoice_prefix'] === 'SIN'
        && $settingsRow['receipt_prefix'] === 'SRC',
        'Company profile and all three document prefixes are saved'
    );
    check(
        abs((float) $settingsRow['default_tax_rate'] - 7.5) < 0.001
        && (int) $settingsRow['default_due_days'] === 12
        && str_contains((string) $settingsRow['bank_details'], 'Smoke Test Bank')
        && $settingsRow['document_footer'] === 'Smoke test footer.',
        'Company defaults, bank details and document footer are saved'
    );
    check(str_contains($settingsSaved['body'], 'Smoke Test Bank') && str_contains($settingsSaved['body'], '7.50'), 'Saved settings are reflected on the settings page');

    $logoFile = sys_get_temp_dir() . '/powerdocs_smoke_logo_' . $runId . '.png';
    write_test_png($logoFile);
    $logoUpload = http_upload($base . '/company/logo', ['_token' => token_from($settingsSaved['body'], 'settings page')], 'logo', $logoFile);
    check(
        $logoUpload['status'] === 200 && str_ends_with((string) parse_url($logoUpload['url'], PHP_URL_PATH), '/company'),
        'Valid PNG logo upload succeeds',
        'status=' . $logoUpload['status'] . ' url=' . $logoUpload['url']
    );
    $stmt = $pdo->prepare('SELECT logo_path FROM companies WHERE id = ?');
    $stmt->execute([$firstCompanyId]);
    $uploadedLogoPath = (string) $stmt->fetchColumn();
    check(
        $uploadedLogoPath !== ''
        && str_starts_with($uploadedLogoPath, 'uploads/logos/company-' . $firstCompanyId . '-')
        && is_file(BASE_PATH . '/public/' . $uploadedLogoPath),
        'Uploaded logo is stored with a generated filename'
    );
    $logoRemoved = post_form('/company/logo/remove', [], $logoUpload['body']);
    check(
        $logoRemoved['status'] === 200 && str_ends_with((string) parse_url($logoRemoved['url'], PHP_URL_PATH), '/company'),
        'Logo removal returns to the settings page',
        'status=' . $logoRemoved['status'] . ' url=' . $logoRemoved['url']
    );
    $stmt->execute([$firstCompanyId]);
    $logoAfterRemoval = $stmt->fetchColumn();
    $logoDiskPath = BASE_PATH . '/public/' . $uploadedLogoPath;
    $logoFileGone = false;
    // Windows can keep a just-uploaded file visible for a few milliseconds after unlink.
    for ($attempt = 0; $attempt < 15; $attempt++) {
        clearstatcache(true, $logoDiskPath);
        if (!is_file($logoDiskPath)) {
            $logoFileGone = true;
            break;
        }
        usleep(100000);
    }
    check(
        $logoAfterRemoval === null && $logoFileGone,
        'Removing the logo clears the database field and deletes the file',
        'db=' . var_export($logoAfterRemoval, true) . ' path=' . $uploadedLogoPath . ' file=' . ($logoFileGone ? 'missing' : 'still exists')
    );

    $teammateEmail = 'smoke.teammate.' . $runId . '@powerdocs.test';
    $stmt = $pdo->prepare(
        'INSERT INTO users (full_name, email, password_hash, email_verified_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute(['Smoke Teammate', $teammateEmail, password_hash('Teammate!2026', PASSWORD_DEFAULT), now(), now(), now()]);
    $teammateId = (int) $pdo->lastInsertId();
    $memberAdded = post_form('/company/team', ['email' => $teammateEmail, 'role' => 'admin'], $logoRemoved['body']);
    check($memberAdded['status'] === 200 && str_contains($memberAdded['body'], 'now has Administrator access'), 'Company Registered account can add an Administrator to the company team');
    $stmt = $pdo->prepare('SELECT role FROM company_members WHERE company_id = ? AND user_id = ?');
    $stmt->execute([$firstCompanyId, $teammateId]);
    check($stmt->fetchColumn() === 'admin', 'Team member is stored with the selected role');
    $memberRemoved = post_form('/company/team/' . $teammateId . '/remove', [], $memberAdded['body']);
    check($memberRemoved['status'] === 200 && str_contains($memberRemoved['body'], 'no longer has access'), 'Owner can remove a team member');
    $stmt->execute([$firstCompanyId, $teammateId]);
    check($stmt->fetchColumn() === false, 'Removed team member loses the company membership');

    // 13. Second company and tenant isolation --------------------------------
    $companyForm = http_request('GET', $base . '/companies/create');
    check($companyForm['status'] === 200 && str_contains($companyForm['body'], 'Create a company'), 'Create-company form renders');
    $secondCompanyName = 'Second Books ' . $runId;
    $second = post_form('/companies', ['name' => $secondCompanyName, 'currency' => 'EUR'], $companyForm['body']);
    check($second['status'] === 200 && str_contains($second['body'], $secondCompanyName) && str_contains($second['body'], 'Dashboard'), 'Second company is created and becomes active');
    $stmt = $pdo->prepare('SELECT c.id FROM companies c JOIN company_members cm ON cm.company_id = c.id WHERE cm.user_id = ? AND c.name = ?');
    $stmt->execute([$userId, $secondCompanyName]);
    $secondCompanyId = (int) $stmt->fetchColumn();
    $companyIds[] = $secondCompanyId;
    check($secondCompanyId > 0 && $secondCompanyId !== $firstCompanyId, 'Second company has its own workspace id');

    $emptyDocs = http_request('GET', $base . '/documents');
    check($emptyDocs['status'] === 200 && str_contains($emptyDocs['body'], 'No documents yet'), 'Second company starts with an empty document list');
    $foreignDoc = http_request('GET', $base . '/documents/' . $invoiceId);
    check($foreignDoc['status'] === 404, 'A document from another company is not accessible from the second company');
    $foreignCustomerEdit = http_request('GET', $base . '/customers/' . $customerId . '/edit');
    check($foreignCustomerEdit['status'] === 404, 'A customer from another company is not accessible from the second company');
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM documents WHERE company_id = ?');
    $stmt->execute([$secondCompanyId]);
    check((int) $stmt->fetchColumn() === 0, 'No documents leak into the second company database scope');

    $switchBack = post_form('/companies/switch', ['company_id' => $firstCompanyId], $emptyDocs['body']);
    check($switchBack['status'] === 200 && str_contains($switchBack['body'], $companyName) && str_contains($switchBack['body'], $invoiceNumber), 'Switching back restores the first company workspace');
    $restoredDoc = http_request('GET', $base . '/documents/' . $invoiceId);
    check($restoredDoc['status'] === 200 && str_contains($restoredDoc['body'], $invoiceNumber), 'First company documents are available again after switching back');

    // 14. Logout and login ----------------------------------------------------
    $dashboardForLogout = http_request('GET', $base . '/dashboard');
    $logout = post_form('/logout', [], $dashboardForLogout['body']);
    check($logout['status'] === 200 && str_ends_with($logout['url'], '/login'), 'Logout returns to the login page');
    $afterLogout = http_request('GET', $base . '/dashboard');
    check(str_ends_with($afterLogout['url'], '/login'), 'Dashboard is protected again after logout');

    $loginPage = http_request('GET', $base . '/login');
    check($loginPage['status'] === 200 && str_contains($loginPage['body'], 'Welcome back'), 'Login page renders');
    $badLogin = post_form('/login', ['email' => $email, 'password' => 'DefinitelyWrong!1'], $loginPage['body']);
    check($badLogin['status'] === 200 && str_contains($badLogin['body'], 'Email or password is incorrect'), 'Wrong password is rejected with a generic error');
    $goodLogin = post_form('/login', ['email' => $email, 'password' => $password], $badLogin['body']);
    check($goodLogin['status'] === 200 && str_contains($goodLogin['body'], 'Dashboard') && str_contains($goodLogin['body'], $companyName), 'Correct credentials sign the user back in');
    $stmt = $pdo->prepare('SELECT last_login_at FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    check($stmt->fetchColumn() !== null, 'Last login timestamp is recorded');

    // 15. Dashboard has live data now ----------------------------------------
    // Switch back to the first company after login (login selects the first company by id).
    $finalDash = http_request('GET', $base . '/dashboard');
    check($finalDash['status'] === 200 && str_contains($finalDash['body'], 'Recent documents') && str_contains($finalDash['body'], $invoiceNumber), 'Dashboard shows the created invoice after login');

    // 16. Company roles: Company Registered, Administrator, Officer, Read-only user
    $ownerJar = $cookieFile;
    $rolePassword = 'RoleTest!2026';
    $officerEmail = 'smoke.officer.' . $runId . '@powerdocs.test';
    $viewerEmail = 'smoke.viewer.' . $runId . '@powerdocs.test';
    $platformEmail = 'smoke.platform.' . $runId . '@powerdocs.test';
    $insertRoleUser = static function (string $name, string $email, string $password, int $isAdmin = 0) use ($pdo): int {
        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, email_verified_at, is_admin, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), now(), $isAdmin, now(), now()]);
        return (int) $pdo->lastInsertId();
    };
    $officerTestId = $insertRoleUser('Smoke Officer', $officerEmail, $rolePassword);
    $viewerTestId = $insertRoleUser('Smoke Viewer', $viewerEmail, $rolePassword);
    $platformTestId = $insertRoleUser('Smoke Platform Admin', $platformEmail, $rolePassword, 1);
    $extraUserIds = array_merge($extraUserIds, [$officerTestId, $viewerTestId, $platformTestId]);

    $ownerSettings = http_request('GET', $base . '/company');
    check($ownerSettings['status'] === 200 && str_contains($ownerSettings['body'], 'Team access'), 'Company Registered account can open team management');
    $officerAdded = post_form('/company/team', ['email' => $officerEmail, 'role' => 'officer'], $ownerSettings['body']);
    check($officerAdded['status'] === 200 && str_contains($officerAdded['body'], 'now has Officer access'), 'Company Registered account can add an Officer');
    $viewerAdded = post_form('/company/team', ['email' => $viewerEmail, 'role' => 'viewer'], $officerAdded['body']);
    check($viewerAdded['status'] === 200 && str_contains($viewerAdded['body'], 'now has Read-only user access'), 'Company Registered account can add a Read-only user');
    $stmt = $pdo->prepare('SELECT role FROM company_members WHERE company_id = ? AND user_id = ?');
    $stmt->execute([$firstCompanyId, $officerTestId]);
    check($stmt->fetchColumn() === 'officer', 'Officer membership is stored with the officer role');
    $stmt->execute([$firstCompanyId, $viewerTestId]);
    check($stmt->fetchColumn() === 'viewer', 'Read-only membership is stored with the viewer role');
    check(http_request('GET', $base . '/admin/documents')['status'] === 403, 'A Company Registered account cannot open the Platform Administrator area');

    // Read-only user session ------------------------------------------------
    $viewerJar = tempnam(sys_get_temp_dir(), 'powerdocs_viewer_');
    $extraCookieFiles[] = $viewerJar;
    $cookieFile = $viewerJar;
    $viewerLoginPage = http_request('GET', $base . '/login');
    $viewerLogin = post_form('/login', ['email' => $viewerEmail, 'password' => $rolePassword], $viewerLoginPage['body']);
    check($viewerLogin['status'] === 200 && str_contains($viewerLogin['body'], 'Read-only access'), 'Read-only user signs in and sees the read-only dashboard');
    $viewerDocs = http_request('GET', $base . '/documents');
    check($viewerDocs['status'] === 200 && str_contains($viewerDocs['body'], $invoiceNumber), 'Read-only user can view all company documents');
    check(!str_contains($viewerDocs['body'], 'New invoice') && str_contains($viewerDocs['body'], 'Read-only access'), 'Read-only user does not see document creation actions');
    $viewerDocShow = http_request('GET', $base . '/documents/' . $invoiceId);
    check($viewerDocShow['status'] === 200 && str_contains($viewerDocShow['body'], 'Read-only user role can view and print'), 'Read-only user can open a document in read-only mode');
    check(!str_contains($viewerDocShow['body'], 'data-open-payment') && !str_contains($viewerDocShow['body'], 'Create public link'), 'Read-only user sees no payment or share creation controls');
    check(http_request('GET', $base . '/documents/create?type=invoice')['status'] === 403, 'Read-only user cannot open the document creation form');
    check(http_request('GET', $base . '/documents/' . $invoiceId . '/edit')['status'] === 403, 'Read-only user cannot open the document edit form');
    check(http_request('GET', $base . '/customers/create')['status'] === 403, 'Read-only user cannot open the customer creation form');
    $viewerBlockedCreate = post_form('/documents', [
        'type' => 'receipt', 'customer_id' => $customerId, 'issue_date' => today(), 'status' => 'issued', 'discount' => '0',
        'description' => ['Blocked'], 'quantity' => ['1'], 'unit_price' => ['1'], 'tax_rate' => ['0'],
        'payment_method' => 'cash', 'notes' => '', 'terms' => '',
    ], $viewerDocs['body']);
    check($viewerBlockedCreate['status'] === 403, 'Read-only user cannot create a document even with a valid CSRF token');
    $viewerBlockedPayment = post_form('/documents/' . $invoiceId . '/payment', ['amount' => '1', 'payment_date' => today(), 'payment_method' => 'cash'], $viewerDocs['body']);
    check($viewerBlockedPayment['status'] === 403, 'Read-only user cannot record a payment');
    $viewerBlockedShare = post_form('/documents/' . $invoiceId . '/share', [], $viewerDocs['body']);
    check($viewerBlockedShare['status'] === 403, 'Read-only user cannot create public share links');
    $viewerSettings = http_request('GET', $base . '/company');
    check(
        $viewerSettings['status'] === 200
        && str_contains($viewerSettings['body'], 'Settings are view-only for your role')
        && str_contains($viewerSettings['body'], 'You are Read-only user'),
        'Read-only user sees company settings in view-only mode'
    );
    check(!str_contains($viewerSettings['body'], 'Save settings'), 'Read-only user sees no settings save button');
    check(post_form('/company', ['name' => 'Blocked'], $viewerSettings['body'])['status'] === 403, 'Read-only user cannot save company settings');
    check(post_form('/company/team', ['email' => $platformEmail, 'role' => 'officer'], $viewerSettings['body'])['status'] === 403, 'Read-only user cannot manage the team');
    $cookieFile = $ownerJar;

    // Officer session --------------------------------------------------------
    $officerJar = tempnam(sys_get_temp_dir(), 'powerdocs_officer_');
    $extraCookieFiles[] = $officerJar;
    $cookieFile = $officerJar;
    $officerLoginPage = http_request('GET', $base . '/login');
    $officerLogin = post_form('/login', ['email' => $officerEmail, 'password' => $rolePassword], $officerLoginPage['body']);
    check($officerLogin['status'] === 200 && str_contains($officerLogin['body'], 'Officer workspace'), 'Officer signs in and sees the Officer workspace role');
    $officerCreate = http_request('GET', $base . '/documents/create?type=invoice');
    check($officerCreate['status'] === 200 && str_contains($officerCreate['body'], 'New invoice'), 'Officer can open the document creation form');
    $officerCustomerForm = http_request('GET', $base . '/customers/create');
    check($officerCustomerForm['status'] === 200 && str_contains($officerCustomerForm['body'], 'Add customer'), 'Officer can open the customer form');
    $officerCustomerSaved = post_form('/customers', [
        'name' => 'Officer Added Customer', 'contact_person' => 'Sam Officer', 'email' => 'officer.customer@example.test',
    ], $officerCustomerForm['body']);
    check($officerCustomerSaved['status'] === 200 && str_ends_with($officerCustomerSaved['url'], '/customers') && str_contains($officerCustomerSaved['body'], 'Officer Added Customer'), 'Officer can create a customer');
    $officerSettings = http_request('GET', $base . '/company');
    check(
        $officerSettings['status'] === 200 && str_contains($officerSettings['body'], 'As an Officer you can create and manage documents and customers'),
        'Officer sees company settings as view-only'
    );
    check(!str_contains($officerSettings['body'], 'Save settings'), 'Officer sees no settings save button');
    check(post_form('/company', ['name' => 'Blocked'], $officerSettings['body'])['status'] === 403, 'Officer cannot save company settings');
    check(post_form('/company/team', ['email' => $viewerEmail, 'role' => 'admin'], $officerSettings['body'])['status'] === 403, 'Officer cannot manage the team');
    check(http_request('GET', $base . '/admin/documents')['status'] === 403, 'Officer cannot open the Platform Administrator area');
    $cookieFile = $ownerJar;

    // Platform Administrator session (read-only, cross-company) -------------
    $adminJar = tempnam(sys_get_temp_dir(), 'powerdocs_admin_');
    $extraCookieFiles[] = $adminJar;
    $cookieFile = $adminJar;
    $adminLoginPage = http_request('GET', $base . '/login');
    $adminLogin = post_form('/login', ['email' => $platformEmail, 'password' => $rolePassword], $adminLoginPage['body']);
    check(
        $adminLogin['status'] === 200 && str_ends_with((string) parse_url($adminLogin['url'], PHP_URL_PATH), '/admin/documents'),
        'Platform Administrator login lands on All company documents'
    );
    check(
        str_contains($adminLogin['body'], 'All company documents')
        && str_contains($adminLogin['body'], $companyName)
        && str_contains($adminLogin['body'], $invoiceNumber)
        && str_contains($adminLogin['body'], $quoteNumber),
        'Platform Administrator sees documents from a company it does not belong to'
    );
    check(str_contains($adminLogin['body'], $secondCompanyName), 'Platform Administrator company filter lists every company');
    $adminDashboard = http_request('GET', $base . '/dashboard');
    check(
        $adminDashboard['status'] === 200 && str_ends_with((string) parse_url($adminDashboard['url'], PHP_URL_PATH), '/admin/documents'),
        'Platform Administrator without a company is routed to the admin overview'
    );
    $adminReceipts = http_request('GET', $base . '/admin/documents?type=receipt');
    check(
        $adminReceipts['status'] === 200
        && str_contains($adminReceipts['body'], $receipt1Number)
        && !str_contains($adminReceipts['body'], $quoteNumber),
        'Type filter on the admin document list works across companies'
    );
    $adminCompanyFilter = http_request('GET', $base . '/admin/documents?company_id=' . $firstCompanyId);
    check(
        $adminCompanyFilter['status'] === 200 && str_contains($adminCompanyFilter['body'], $invoiceNumber) && str_contains($adminCompanyFilter['body'], 'result'),
        'Company filter on the admin document list returns that company’s documents'
    );
    $adminDetail = http_request('GET', $base . '/admin/documents/' . $invoiceId);
    check(
        $adminDetail['status'] === 200
        && str_contains($adminDetail['body'], 'Read-only Administrator view')
        && str_contains($adminDetail['body'], $invoiceNumber),
        'Platform Administrator can open a read-only detail view for any company document'
    );
    check(
        !str_contains($adminDetail['body'], 'Record payment')
        && !str_contains($adminDetail['body'], 'Delete document')
        && !str_contains($adminDetail['body'], 'Convert to invoice'),
        'Platform Administrator document view exposes no write actions'
    );
    $adminPrint = http_request('GET', $base . '/admin/documents/' . $invoiceId . '/print');
    check($adminPrint['status'] === 200 && str_contains($adminPrint['body'], $invoiceNumber) && str_contains($adminPrint['body'], 'Print / Save PDF'), 'Platform Administrator can print any company document');
    $adminCompanyRoute = http_request('GET', $base . '/documents/' . $invoiceId);
    check(
        $adminCompanyRoute['status'] === 200 && str_ends_with((string) parse_url($adminCompanyRoute['url'], PHP_URL_PATH), '/admin/documents'),
        'Platform Administrator cannot enter a company write workspace'
    );
    $adminTryShare = post_form('/documents/' . $invoiceId . '/share', [], $adminLogin['body']);
    $stmt = $pdo->prepare('SELECT public_token FROM documents WHERE id = ?');
    $stmt->execute([$invoiceId]);
    check($adminTryShare['status'] === 200 && $stmt->fetchColumn() === null, 'Platform Administrator cannot create share links on company documents');
    $cookieFile = $ownerJar;
    check(http_request('GET', $base . '/admin/documents')['status'] === 403, 'Company Registered account remains blocked from the admin area after switching sessions');

    // 17. Monthly numbering: a previous month starts at 001 while the existing
    // current-month quotation continues at 002.
    $monthPeriod = substr($quoteNumber, 4, 7);
    $previousMonthPeriod = (new DateTimeImmutable($monthPeriod . '-01'))->modify('-1 month')->format('Y-m');
    $monthForm = http_request('GET', $base . '/documents/create?type=quotation');
    $previousQuotePayload = $quotePayload;
    $previousQuotePayload['issue_date'] = $previousMonthPeriod . '-15';
    $previousQuotePayload['due_date'] = add_days($previousQuotePayload['issue_date'], 14);
    $previousQuotePayload['reference'] = 'SMOKE-Q-PREV';
    $previousQuoteSaved = post_form('/documents', $previousQuotePayload, $monthForm['body']);
    preg_match('/(SQT-\d{4}-\d{2}-\d{3})/', $previousQuoteSaved['body'], $previousQuoteNumberMatch);
    $previousQuoteNumber = $previousQuoteNumberMatch[1] ?? '';
    check($previousQuoteNumber === 'SQT-' . $previousMonthPeriod . '-001', 'A previous month starts its own sequence at 001', $previousQuoteNumber);

    $currentMonthForm = http_request('GET', $base . '/documents/create?type=quotation');
    $currentQuotePayload = $quotePayload;
    $currentQuotePayload['issue_date'] = $monthPeriod . '-15';
    $currentQuotePayload['due_date'] = add_days($currentQuotePayload['issue_date'], 14);
    $currentQuotePayload['reference'] = 'SMOKE-Q-MONTH';
    $currentQuoteSaved = post_form('/documents', $currentQuotePayload, $currentMonthForm['body']);
    preg_match('/(SQT-\d{4}-\d{2}-\d{3})/', $currentQuoteSaved['body'], $currentQuoteNumberMatch);
    $currentQuoteNumber = $currentQuoteNumberMatch[1] ?? '';
    check($currentQuoteNumber === 'SQT-' . $monthPeriod . '-002', 'The current month continues its own sequence at 002', $currentQuoteNumber);
} catch (Throwable $e) {
    $failures[] = 'Exception: ' . $e->getMessage();
    fwrite(STDERR, "\nTEST EXCEPTION: " . $e->getMessage() . "\n");
} finally {
    try {
        if ($userId !== null) {
            $stmt = $pdo->prepare('SELECT company_id FROM company_members WHERE user_id = ?');
            $stmt->execute([$userId]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $cid) {
                $pdo->prepare('DELETE FROM companies WHERE id = ?')->execute([(int) $cid]);
                foreach (glob(BASE_PATH . '/public/uploads/logos/company-' . (int) $cid . '-*') ?: [] as $logoPath) {
                    @unlink($logoPath);
                }
            }
            $pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
        }
        if ($teammateId !== null) {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$teammateId]);
        }
        foreach ($extraUserIds as $extraUserId) {
            if ($extraUserId !== null) {
                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([(int) $extraUserId]);
            }
        }
    } catch (Throwable $cleanupError) {
        fwrite(STDERR, 'Cleanup warning: ' . $cleanupError->getMessage() . "\n");
    }
    foreach (glob(BASE_PATH . '/storage/mail/*' . preg_replace('/[^a-z0-9]+/i', '-', $email) . '*.eml') ?: [] as $mailFile) {
        @unlink($mailFile);
    }
    if (is_string($logoFile) && is_file($logoFile)) {
        @unlink($logoFile);
    }
    foreach (array_merge([$mainCookieFile], $extraCookieFiles) as $jarFile) {
        if (is_string($jarFile) && is_file($jarFile)) {
            @unlink($jarFile);
        }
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
fwrite(STDOUT, "All smoke checks passed.\n");
exit(0);
