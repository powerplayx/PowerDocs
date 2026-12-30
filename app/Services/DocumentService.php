<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use PDO;
use RuntimeException;
use Throwable;

final class DocumentService
{
    public const TYPES = ['quotation', 'invoice', 'receipt'];

    /**
     * Validate and normalize document input. All monetary values are recomputed server-side.
     *
     * @return array{0: array<string,mixed>, 1: array<string,string>}
     */
    public static function validateInput(array $post, string $type, int $companyId, array $company): array
    {
        $errors = [];

        if (!in_array($type, self::TYPES, true)) {
            return [[], ['type' => t('Choose a valid document type.')]];
        }

        $allowedStatuses = array_keys(document_statuses($type));
        $status = (string) ($post['status'] ?? 'draft');
        if (!in_array($status, $allowedStatuses, true)) {
            $status = $type === 'receipt' ? 'issued' : 'draft';
        }

        $customerId = filter_var($post['customer_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $customer = null;
        if ($customerId !== false) {
            $stmt = db()->prepare('SELECT id, name FROM customers WHERE id = ? AND company_id = ? LIMIT 1');
            $stmt->execute([(int) $customerId, $companyId]);
            $customer = $stmt->fetch() ?: null;
        }
        if (!$customer) {
            $errors['customer_id'] = t('Choose a customer for this document.');
        }

        $issueDate = self::parseDate((string) ($post['issue_date'] ?? ''));
        if ($issueDate === null) {
            $errors['issue_date'] = t('Enter a valid issue date.');
        }

        $dueDateRaw = trim((string) ($post['due_date'] ?? ''));
        $dueDate = null;
        if ($type !== 'receipt' && $dueDateRaw !== '') {
            $dueDate = self::parseDate($dueDateRaw);
            if ($dueDate === null) {
                $errors['due_date'] = $type === 'invoice' ? t('Enter a valid due date.') : t('Enter a valid expiry date.');
            } elseif ($issueDate !== null && $dueDate < $issueDate) {
                $errors['due_date'] = $type === 'invoice' ? t('Due date cannot be earlier than the issue date.') : t('Expiry date cannot be earlier than the issue date.');
            }
        }

        // Each company workspace keeps a single base currency so totals, reports and
        // payments remain directly comparable. Currency is changed in company settings.
        $currency = strtoupper((string) ($company['currency'] ?? 'USD'));
        if (!array_key_exists($currency, supported_currencies())) {
            $currency = 'USD';
        }

        $discountRaw = trim((string) ($post['discount'] ?? '0'));
        if ($discountRaw === '') {
            $discountRaw = '0';
        }
        $discount = is_numeric($discountRaw) ? round((float) $discountRaw, 2) : null;
        if ($discount === null || $discount < 0) {
            $errors['discount'] = t('Enter a discount of zero or more.');
            $discount = 0.0;
        } elseif ($discount > 999999999.99) {
            $errors['discount'] = t('The discount amount is too large.');
        }

        $descriptions = is_array($post['description'] ?? null) ? $post['description'] : [];
        $quantities = is_array($post['quantity'] ?? null) ? $post['quantity'] : [];
        $prices = is_array($post['unit_price'] ?? null) ? $post['unit_price'] : [];
        $taxRates = is_array($post['tax_rate'] ?? null) ? $post['tax_rate'] : [];

        $rowCount = max(count($descriptions), count($quantities), count($prices), count($taxRates));
        $items = [];
        $itemErrors = [];

        if ($rowCount === 0) {
            $itemErrors[] = t('Add at least one line item.');
        }

        for ($i = 0; $i < $rowCount; $i++) {
            $description = trim((string) ($descriptions[$i] ?? ''));
            $quantityRaw = trim((string) ($quantities[$i] ?? ''));
            $priceRaw = trim((string) ($prices[$i] ?? ''));
            $taxRaw = trim((string) ($taxRates[$i] ?? ''));
            $lineNumber = $i + 1;

            // Ignore completely blank extra rows.
            if ($description === '' && $quantityRaw === '' && $priceRaw === '' && $taxRaw === '') {
                continue;
            }

            $lineOk = true;
            if ($description === '') {
                $itemErrors[] = t('Line :number: enter a description.', ['number' => $lineNumber]);
                $lineOk = false;
            } elseif (mb_strlen($description) > 500) {
                $itemErrors[] = t('Line :number: description is too long (max 500 characters).', ['number' => $lineNumber]);
                $lineOk = false;
            }

            if ($quantityRaw === '' || !is_numeric($quantityRaw)) {
                $itemErrors[] = t('Line :number: enter a valid quantity.', ['number' => $lineNumber]);
                $lineOk = false;
                $quantity = 0.0;
            } else {
                $quantity = (float) $quantityRaw;
                if ($quantity <= 0 || $quantity > 1000000) {
                    $itemErrors[] = t('Line :number: quantity must be greater than 0 and no more than 1,000,000.', ['number' => $lineNumber]);
                    $lineOk = false;
                }
            }

            if ($priceRaw === '' || !is_numeric($priceRaw)) {
                $itemErrors[] = t('Line :number: enter a valid unit price.', ['number' => $lineNumber]);
                $lineOk = false;
                $unitPrice = 0.0;
            } else {
                $unitPrice = (float) $priceRaw;
                if ($unitPrice < 0 || $unitPrice > 999999999.99) {
                    $itemErrors[] = t('Line :number: unit price must be zero or more.', ['number' => $lineNumber]);
                    $lineOk = false;
                }
            }

            if ($taxRaw === '') {
                $taxRate = 0.0;
            } elseif (!is_numeric($taxRaw)) {
                $itemErrors[] = t('Line :number: enter a valid tax rate.', ['number' => $lineNumber]);
                $taxRate = 0.0;
                $lineOk = false;
            } else {
                $taxRate = (float) $taxRaw;
                if ($taxRate < 0 || $taxRate > 100) {
                    $itemErrors[] = t('Line :number: tax rate must be between 0 and 100.', ['number' => $lineNumber]);
                    $lineOk = false;
                }
            }

            if ($lineOk) {
                $items[] = [
                    'description' => $description,
                    'quantity' => round($quantity, 3),
                    'unit_price' => round($unitPrice, 2),
                    'tax_rate' => round($taxRate, 2),
                    'line_total' => round($quantity * $unitPrice, 2),
                ];
            }
        }

        if ($itemErrors !== []) {
            $errors['items'] = implode(' ', array_slice($itemErrors, 0, 4));
        } elseif ($items === []) {
            $errors['items'] = t('Add at least one line item.');
        }

        $totals = self::calculateTotals($items, 0.0);
        if ($discount !== null && $discount > $totals['subtotal'] + 0.0001 && !isset($errors['items'])) {
            $errors['discount'] = t('Discount cannot be more than the subtotal.');
        }
        $totals = self::calculateTotals($items, (float) $discount);

        $reference = trim((string) ($post['reference'] ?? ''));
        if (mb_strlen($reference) > 120) {
            $errors['reference'] = t('Reference is too long (max 120 characters).');
        }

        $notes = trim((string) ($post['notes'] ?? ''));
        if (mb_strlen($notes) > 5000) {
            $errors['notes'] = t('Notes are too long (max 5,000 characters).');
        }

        $terms = trim((string) ($post['terms'] ?? ''));
        if (mb_strlen($terms) > 5000) {
            $errors['terms'] = t('Terms are too long (max 5,000 characters).');
        }

        $paymentMethod = null;
        $paymentReference = null;
        if ($type === 'receipt') {
            $paymentMethod = (string) ($post['payment_method'] ?? 'bank_transfer');
            if (!in_array($paymentMethod, payment_method_slugs(), true)) {
                $errors['payment_method'] = t('Choose a valid payment method.');
                $paymentMethod = 'bank_transfer';
            }
            $paymentReference = trim((string) ($post['payment_reference'] ?? ''));
            if (mb_strlen($paymentReference) > 120) {
                $errors['payment_reference'] = t('Payment reference is too long (max 120 characters).');
            }
            if ($paymentReference === '') {
                $paymentReference = null;
            }
        }

        $data = [
            'customer_id' => $customer ? (int) $customer['id'] : null,
            'type' => $type,
            'status' => $status,
            'issue_date' => $issueDate,
            'due_date' => $dueDate,
            'currency' => $currency,
            'reference' => $reference !== '' ? $reference : null,
            'discount' => round((float) $discount, 2),
            'subtotal' => $totals['subtotal'],
            'tax_total' => $totals['tax_total'],
            'total' => $totals['total'],
            'payment_method' => $paymentMethod,
            'payment_reference' => $paymentReference,
            'notes' => $notes !== '' ? $notes : null,
            'terms' => $terms !== '' ? $terms : null,
            'items' => $items,
        ];

        return [$data, $errors];
    }

    /**
     * @param array<int,array{description:string,quantity:float|int|string,unit_price:float|int|string,tax_rate:float|int|string,line_total?:float|int|string}> $items
     * @return array{subtotal:float,tax_total:float,discount:float,total:float}
     */
    public static function calculateTotals(array $items, float $discount = 0.0): array
    {
        $subtotal = 0.0;
        $taxTotal = 0.0;
        foreach ($items as $item) {
            $lineTotal = round((float) $item['quantity'] * (float) $item['unit_price'], 2);
            $subtotal += $lineTotal;
            $taxTotal += round($lineTotal * (float) $item['tax_rate'] / 100, 2);
        }
        $subtotal = round($subtotal, 2);
        $taxTotal = round($taxTotal, 2);
        $discount = max(0.0, round($discount, 2));
        return [
            'subtotal' => $subtotal,
            'tax_total' => $taxTotal,
            'discount' => $discount,
            'total' => round($subtotal + $taxTotal - $discount, 2),
        ];
    }

    public static function nextNumber(int $companyId, string $type, string $issueDate, array $company): string
    {
        $year = (int) substr($issueDate, 0, 4);
        $month = max(1, min(12, (int) substr($issueDate, 5, 2)));
        $pdo = db();

        $stmt = $pdo->prepare(
            'INSERT INTO document_sequences (company_id, type, year, month, last_number)
             VALUES (?, ?, ?, ?, 1)
             ON DUPLICATE KEY UPDATE last_number = last_number + 1'
        );
        $stmt->execute([$companyId, $type, $year, $month]);

        $stmt = $pdo->prepare('SELECT last_number FROM document_sequences WHERE company_id = ? AND type = ? AND year = ? AND month = ?');
        $stmt->execute([$companyId, $type, $year, $month]);
        $next = (int) $stmt->fetchColumn();

        $prefixKey = $type . '_prefix';
        $prefix = CompanyService::normalizePrefix((string) ($company[$prefixKey] ?? ''));
        if ($prefix === '') {
            $prefix = strtoupper(substr($type, 0, 3));
        }

        return $prefix . '-' . $year . '-' . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    public static function create(array $data, int $companyId, int $userId, array $company): int
    {
        $pdo = db();
        $now = now();
        $pdo->beginTransaction();
        try {
            $number = self::nextNumber($companyId, (string) $data['type'], (string) $data['issue_date'], $company);
            $id = self::insertDocument([
                'company_id' => $companyId,
                'customer_id' => $data['customer_id'],
                'type' => $data['type'],
                'number' => $number,
                'status' => $data['status'],
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'],
                'currency' => $data['currency'],
                'reference' => $data['reference'],
                'discount' => $data['discount'],
                'subtotal' => $data['subtotal'],
                'tax_total' => $data['tax_total'],
                'total' => $data['total'],
                'amount_paid' => $data['type'] === 'receipt' ? $data['total'] : 0,
                'payment_method' => $data['payment_method'],
                'payment_reference' => $data['payment_reference'],
                'notes' => $data['notes'],
                'terms' => $data['terms'],
                'source_document_id' => null,
                'created_by' => $userId,
                'updated_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ], $data['items']);
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function update(int $documentId, string $type, array $data, int $userId): void
    {
        $pdo = db();
        $now = now();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'UPDATE documents SET
                    customer_id = :customer_id, status = :status, issue_date = :issue_date, due_date = :due_date,
                    currency = :currency, reference = :reference, discount = :discount, subtotal = :subtotal,
                    tax_total = :tax_total, total = :total, payment_method = :payment_method,
                    payment_reference = :payment_reference, notes = :notes, terms = :terms,
                    updated_by = :updated_by, updated_at = :updated_at
                 WHERE id = :id'
            );
            $stmt->execute([
                'customer_id' => $data['customer_id'],
                'status' => $data['status'],
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'],
                'currency' => $data['currency'],
                'reference' => $data['reference'],
                'discount' => $data['discount'],
                'subtotal' => $data['subtotal'],
                'tax_total' => $data['tax_total'],
                'total' => $data['total'],
                'payment_method' => $data['payment_method'],
                'payment_reference' => $data['payment_reference'],
                'notes' => $data['notes'],
                'terms' => $data['terms'],
                'updated_by' => $userId,
                'updated_at' => $now,
                'id' => $documentId,
            ]);

            $stmt = $pdo->prepare('DELETE FROM document_items WHERE document_id = ?');
            $stmt->execute([$documentId]);
            self::insertItems($documentId, $data['items']);

            // Receipts always represent the full amount received.
            if ($type === 'receipt') {
                $stmt = $pdo->prepare('UPDATE documents SET amount_paid = total WHERE id = ?');
                $stmt->execute([$documentId]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function convertQuoteToInvoice(int $quoteId, int $companyId, int $userId, array $company): int
    {
        $pdo = db();
        $now = now();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM documents WHERE id = ? AND company_id = ? FOR UPDATE');
            $stmt->execute([$quoteId, $companyId]);
            $quote = $stmt->fetch();
            if (!$quote) {
                throw new DomainException(t('Quotation not found.'));
            }
            if ($quote['type'] !== 'quotation') {
                throw new RuntimeException(t('Only quotations can be converted to invoices.'));
            }
            if (in_array($quote['status'], ['declined', 'expired', 'void'], true)) {
                throw new RuntimeException(t('Only draft, sent or accepted quotations can be converted to an invoice.'));
            }

            $stmt = $pdo->prepare("SELECT id FROM documents WHERE source_document_id = ? AND type = 'invoice' AND company_id = ? LIMIT 1");
            $stmt->execute([$quoteId, $companyId]);
            if ($stmt->fetchColumn()) {
                throw new RuntimeException(t('This quotation has already been converted to an invoice.'));
            }

            $items = self::items($quoteId);
            if ($items === []) {
                throw new RuntimeException(t('This quotation has no line items, so it cannot be converted.'));
            }

            $issueDate = today();
            $dueDays = max(0, (int) ($company['default_due_days'] ?? 30));
            $number = self::nextNumber($companyId, 'invoice', $issueDate, $company);
            $invoiceId = self::insertDocument([
                'company_id' => $companyId,
                'customer_id' => $quote['customer_id'],
                'type' => 'invoice',
                'number' => $number,
                'status' => 'draft',
                'issue_date' => $issueDate,
                'due_date' => add_days($issueDate, $dueDays),
                'currency' => $quote['currency'],
                'reference' => $quote['reference'],
                'discount' => $quote['discount'],
                'subtotal' => $quote['subtotal'],
                'tax_total' => $quote['tax_total'],
                'total' => $quote['total'],
                'amount_paid' => 0,
                'payment_method' => null,
                'payment_reference' => null,
                'notes' => $quote['notes'],
                'terms' => $quote['terms'],
                'source_document_id' => $quoteId,
                'created_by' => $userId,
                'updated_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ], array_map(static fn (array $item): array => [
                'description' => $item['description'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'tax_rate' => $item['tax_rate'],
                'line_total' => $item['line_total'],
            ], $items));

            $stmt = $pdo->prepare("UPDATE documents SET status = 'accepted', updated_by = ?, updated_at = ? WHERE id = ?");
            $stmt->execute([$userId, $now, $quoteId]);
            $pdo->commit();
            return $invoiceId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array{0: array<string,mixed>, 1: array<string,string>}
     */
    public static function validatePayment(array $post, array $invoice): array
    {
        $errors = [];
        $balance = max(0.0, round((float) $invoice['total'] - (float) $invoice['amount_paid'], 2));

        $amountRaw = trim((string) ($post['amount'] ?? ''));
        $amount = is_numeric($amountRaw) ? round((float) $amountRaw, 2) : null;
        if ($amount === null || $amount <= 0) {
            $errors['amount'] = t('Enter a payment amount greater than zero.');
            $amount = 0.0;
        } elseif ($amount > $balance + 0.001) {
            $errors['amount'] = t('Payment cannot be more than the outstanding balance of :amount.', ['amount' => money($balance, (string) $invoice['currency'])]);
        }

        $date = self::parseDate((string) ($post['payment_date'] ?? ''));
        if ($date === null) {
            $errors['payment_date'] = t('Enter a valid payment date.');
        } elseif ($date < (string) $invoice['issue_date']) {
            $errors['payment_date'] = t('Payment date cannot be earlier than the invoice issue date.');
        }

        $method = (string) ($post['payment_method'] ?? 'bank_transfer');
        if (!in_array($method, payment_method_slugs(), true)) {
            $errors['payment_method'] = t('Choose a valid payment method.');
            $method = 'bank_transfer';
        }

        $reference = trim((string) ($post['payment_reference'] ?? ''));
        if (mb_strlen($reference) > 120) {
            $errors['payment_reference'] = t('Reference is too long (max 120 characters).');
        }

        $notes = trim((string) ($post['notes'] ?? ''));
        if (mb_strlen($notes) > 1000) {
            $errors['notes'] = t('Notes are too long (max 1,000 characters).');
        }

        if ($balance <= 0.004) {
            $errors['amount'] = t('This invoice has no outstanding balance.');
        }

        return [[
            'amount' => $amount,
            'payment_date' => $date ?? today(),
            'payment_method' => $method,
            'payment_reference' => $reference !== '' ? $reference : null,
            'notes' => $notes !== '' ? $notes : null,
        ], $errors];
    }

    /**
     * Record a payment against an invoice and issue a linked receipt.
     *
     * @return array{id:int,number:string,amount:float}
     */
    public static function recordPayment(int $invoiceId, int $companyId, int $userId, array $company, array $input): array
    {
        $pdo = db();
        $now = now();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM documents WHERE id = ? AND company_id = ? FOR UPDATE');
            $stmt->execute([$invoiceId, $companyId]);
            $invoice = $stmt->fetch();
            if (!$invoice) {
                throw new DomainException(t('Invoice not found.'));
            }
            if ($invoice['type'] !== 'invoice') {
                throw new RuntimeException(t('Payments can only be recorded against invoices.'));
            }
            if (!in_array($invoice['status'], ['sent', 'partially_paid'], true)) {
                throw new RuntimeException(t('Only sent or partially paid invoices can receive a payment. Mark the invoice as sent first.'));
            }

            [$payment, $errors] = self::validatePayment($input, $invoice);
            if ($errors !== []) {
                throw new RuntimeException((string) reset($errors));
            }

            $amount = (float) $payment['amount'];
            $paymentDate = (string) $payment['payment_date'];
            $number = self::nextNumber($companyId, 'receipt', $paymentDate, $company);

            $notes = $payment['notes'] ?? t('Payment received against :number.', ['number' => $invoice['number']]);
            $receiptId = self::insertDocument([
                'company_id' => $companyId,
                'customer_id' => $invoice['customer_id'],
                'type' => 'receipt',
                'number' => $number,
                'status' => 'issued',
                'issue_date' => $paymentDate,
                'due_date' => null,
                'currency' => $invoice['currency'],
                'reference' => $invoice['number'],
                'discount' => 0,
                'subtotal' => $amount,
                'tax_total' => 0,
                'total' => $amount,
                'amount_paid' => $amount,
                'payment_method' => $payment['payment_method'],
                'payment_reference' => $payment['payment_reference'],
                'notes' => $notes,
                'terms' => null,
                'source_document_id' => $invoiceId,
                'created_by' => $userId,
                'updated_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ], [[
                'description' => 'Payment received against ' . $invoice['number'],
                'quantity' => 1,
                'unit_price' => $amount,
                'tax_rate' => 0,
                'line_total' => $amount,
            ]]);

            $newPaid = min((float) $invoice['total'], round((float) $invoice['amount_paid'] + $amount, 2));
            $newStatus = ($newPaid + 0.004 >= (float) $invoice['total']) ? 'paid' : 'partially_paid';

            $stmt = $pdo->prepare('UPDATE documents SET amount_paid = ?, status = ?, updated_by = ?, updated_at = ? WHERE id = ?');
            $stmt->execute([$newPaid, $newStatus, $userId, $now, $invoiceId]);
            $pdo->commit();
            return ['id' => $receiptId, 'number' => $number, 'amount' => $amount];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function find(int $id, ?int $companyId = null): ?array
    {
        $sql = "SELECT d.*,
                       c.name AS customer_name, c.contact_person AS customer_contact, c.email AS customer_email,
                       c.phone AS customer_phone, c.billing_address AS customer_address, c.city AS customer_city,
                       c.state AS customer_state, c.postal_code AS customer_postal, c.country AS customer_country,
                       c.tax_id AS customer_tax_id, cu.full_name AS created_by_name
                FROM documents d
                LEFT JOIN customers c ON c.id = d.customer_id
                LEFT JOIN users cu ON cu.id = d.created_by
                WHERE d.id = ?";
        $params = [$id];
        if ($companyId !== null) {
            $sql .= ' AND d.company_id = ?';
            $params[] = $companyId;
        }
        $sql .= ' LIMIT 1';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findPublic(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
            return null;
        }
        $sql = "SELECT d.*,
                       c.name AS customer_name, c.contact_person AS customer_contact, c.email AS customer_email,
                       c.phone AS customer_phone, c.billing_address AS customer_address, c.city AS customer_city,
                       c.state AS customer_state, c.postal_code AS customer_postal, c.country AS customer_country,
                       c.tax_id AS customer_tax_id, cu.full_name AS created_by_name
                FROM documents d
                LEFT JOIN customers c ON c.id = d.customer_id
                LEFT JOIN users cu ON cu.id = d.created_by
                WHERE d.public_token = ?
                LIMIT 1";
        $stmt = db()->prepare($sql);
        $stmt->execute([$token]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function items(int $documentId): array
    {
        $stmt = db()->prepare(
            'SELECT description, quantity, unit_price, tax_rate, line_total
             FROM document_items WHERE document_id = ? ORDER BY position ASC, id ASC'
        );
        $stmt->execute([$documentId]);
        return $stmt->fetchAll();
    }

    public static function children(int $documentId, int $companyId): array
    {
        $stmt = db()->prepare(
            'SELECT id, type, number, status, issue_date, due_date, currency, total, amount_paid
             FROM documents WHERE source_document_id = ? AND company_id = ?
             ORDER BY issue_date ASC, id ASC'
        );
        $stmt->execute([$documentId, $companyId]);
        return $stmt->fetchAll();
    }

    public static function isEditable(array $document, array $children): bool
    {
        if ($children !== []) {
            return false;
        }
        if ($document['type'] === 'receipt' && !empty($document['source_document_id'])) {
            return false;
        }
        if ($document['type'] === 'invoice' && abs((float) $document['amount_paid']) > 0.004) {
            return false;
        }
        return true;
    }

    public static function balance(array $invoice): float
    {
        return max(0.0, round((float) $invoice['total'] - (float) $invoice['amount_paid'], 2));
    }

    public static function parseDate(string $value): ?string
    {
        $value = trim($value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            return null;
        }
        $year = (int) $date->format('Y');
        if ($year < 2000 || $year > 2100) {
            return null;
        }
        return $value;
    }

    private static function insertDocument(array $fields, array $items): int
    {
        $pdo = db();
        $stmt = $pdo->prepare(
            'INSERT INTO documents
                (company_id, customer_id, type, number, status, issue_date, due_date, currency, reference,
                 discount, subtotal, tax_total, total, amount_paid, payment_method, payment_reference,
                 notes, terms, source_document_id, created_by, updated_by, created_at, updated_at)
             VALUES
                (:company_id, :customer_id, :type, :number, :status, :issue_date, :due_date, :currency, :reference,
                 :discount, :subtotal, :tax_total, :total, :amount_paid, :payment_method, :payment_reference,
                 :notes, :terms, :source_document_id, :created_by, :updated_by, :created_at, :updated_at)'
        );
        $stmt->execute([
            'company_id' => $fields['company_id'],
            'customer_id' => $fields['customer_id'],
            'type' => $fields['type'],
            'number' => $fields['number'],
            'status' => $fields['status'],
            'issue_date' => $fields['issue_date'],
            'due_date' => $fields['due_date'],
            'currency' => $fields['currency'],
            'reference' => $fields['reference'],
            'discount' => self::moneyValue($fields['discount']),
            'subtotal' => self::moneyValue($fields['subtotal']),
            'tax_total' => self::moneyValue($fields['tax_total']),
            'total' => self::moneyValue($fields['total']),
            'amount_paid' => self::moneyValue($fields['amount_paid']),
            'payment_method' => $fields['payment_method'],
            'payment_reference' => $fields['payment_reference'],
            'notes' => $fields['notes'],
            'terms' => $fields['terms'],
            'source_document_id' => $fields['source_document_id'],
            'created_by' => $fields['created_by'],
            'updated_by' => $fields['updated_by'],
            'created_at' => $fields['created_at'],
            'updated_at' => $fields['updated_at'],
        ]);
        $id = (int) $pdo->lastInsertId();
        self::insertItems($id, $items);
        return $id;
    }

    private static function insertItems(int $documentId, array $items): void
    {
        $stmt = db()->prepare(
            'INSERT INTO document_items (document_id, position, description, quantity, unit_price, tax_rate, line_total)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        foreach (array_values($items) as $position => $item) {
            $lineTotal = round((float) $item['quantity'] * (float) $item['unit_price'], 2);
            $stmt->execute([
                $documentId,
                $position,
                (string) $item['description'],
                number_format((float) $item['quantity'], 3, '.', ''),
                self::moneyValue($item['unit_price']),
                number_format((float) $item['tax_rate'], 2, '.', ''),
                self::moneyValue($lineTotal),
            ]);
        }
    }

    private static function moneyValue(float|int|string|null $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
