<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\DocumentService;
use DomainException;
use Throwable;

final class DocumentController extends Controller
{
    public function index(): void
    {
        $company = require_company();
        $companyId = (int) $company['id'];

        $type = (string) ($_GET['type'] ?? 'all');
        if (!in_array($type, DocumentService::TYPES, true)) {
            $type = 'all';
        }
        $statusOptions = $this->statusOptions();
        $status = (string) ($_GET['status'] ?? '');
        if (!array_key_exists($status, $statusOptions)) {
            $status = '';
        }
        $q = trim((string) ($_GET['q'] ?? ''));
        $customerId = (int) (filter_var($_GET['customer_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $customerName = '';
        if ($customerId > 0) {
            $stmt = db()->prepare('SELECT name FROM customers WHERE id = ? AND company_id = ? LIMIT 1');
            $stmt->execute([$customerId, $companyId]);
            $customerName = (string) ($stmt->fetchColumn() ?: '');
            if ($customerName === '') {
                $customerId = 0;
            }
        }

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 10;

        $where = ['d.company_id = ?'];
        $params = [$companyId];
        if ($type !== 'all') {
            $where[] = 'd.type = ?';
            $params[] = $type;
        }
        if ($status !== '') {
            $where[] = 'd.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(d.number LIKE ? OR d.reference LIKE ? OR c.name LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        if ($customerId > 0) {
            $where[] = 'd.customer_id = ?';
            $params[] = $customerId;
        }
        $whereSql = implode(' AND ', $where);

        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM documents d LEFT JOIN customers c ON c.id = d.customer_id WHERE ' . $whereSql
        );
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;

        $stmt = db()->prepare(
            "SELECT d.*, c.name AS customer_name
             FROM documents d
             LEFT JOIN customers c ON c.id = d.customer_id
             WHERE {$whereSql}
             ORDER BY d.issue_date DESC, d.id DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);
        $documents = $stmt->fetchAll();

        $stmt = db()->prepare('SELECT type, COUNT(*) AS total FROM documents WHERE company_id = ? GROUP BY type');
        $stmt->execute([$companyId]);
        $typeCounts = ['quotation' => 0, 'invoice' => 0, 'receipt' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $typeCounts[(string) $row['type']] = (int) $row['total'];
        }

        $queryParams = array_filter([
            'type' => $type !== 'all' ? $type : '',
            'status' => $status,
            'q' => $q,
            'customer_id' => $customerId > 0 ? $customerId : '',
        ], static fn ($v): bool => $v !== '' && $v !== null);

        $this->view('documents/index', [
            'title' => t('Documents'),
            'company' => $company,
            'documents' => $documents,
            'typeCounts' => $typeCounts,
            'totalCount' => array_sum($typeCounts),
            'activeType' => $type,
            'activeStatus' => $status,
            'statusOptions' => $statusOptions,
            'q' => $q,
            'customerId' => $customerId,
            'customerName' => $customerName,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'queryParams' => $queryParams,
            'newDocumentType' => $type !== 'all' ? $type : 'invoice',
        ]);
    }

    public function create(): void
    {
        $company = require_company_writer();
        $type = (string) ($_GET['type'] ?? 'invoice');
        if (!in_array($type, DocumentService::TYPES, true)) {
            $type = 'invoice';
        }

        $customers = $this->customersForCompany((int) $company['id']);
        $document = $this->blankDocument($company, $type);
        $requestedCustomer = (int) (filter_var($_GET['customer_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        if ($requestedCustomer > 0 && in_array($requestedCustomer, array_map('intval', array_column($customers, 'id')), true)) {
            $document['customer_id'] = $requestedCustomer;
        }

        $items = $this->itemsFromOld([[
            'description' => '',
            'quantity' => 1,
            'unit_price' => 0,
            'tax_rate' => (float) $company['default_tax_rate'],
        ]]);

        $this->view('documents/form', [
            'title' => match ($type) {
                'quotation' => t('New quotation'),
                'receipt' => t('New receipt'),
                default => t('New invoice'),
            },
            'company' => $company,
            'document' => $document,
            'items' => $items,
            'customers' => $customers,
            'isEdit' => false,
            'formAction' => url('/documents'),
            'type' => $type,
        ]);
    }

    public function store(): void
    {
        $company = require_company_writer();
        $type = (string) ($_POST['type'] ?? '');
        if (!in_array($type, DocumentService::TYPES, true)) {
            flash('error', t('Choose a valid document type.'));
            redirect('/documents/create');
        }

        [$data, $errors] = DocumentService::validateInput($_POST, $type, (int) $company['id'], $company);
        if ($errors !== []) {
            flash_errors($errors, $_POST);
            redirect('/documents/create?type=' . $type);
        }

        try {
            $id = DocumentService::create($data, (int) $company['id'], (int) auth_id(), $company);
        } catch (Throwable $e) {
            error_log('[PowerDocs] Create document failed: ' . $e);
            flash('error', t('We could not save the document. Please try again.'));
            flash_errors([], $_POST);
            redirect('/documents/create?type=' . $type);
        }

        flash('success', t(':type created successfully.', ['type' => doc_type_meta($type)['label']]));
        redirect('/documents/' . $id);
    }

    public function show(string $id): void
    {
        $company = require_company();
        $document = $this->findDoc($id, (int) $company['id']);
        $items = DocumentService::items((int) $document['id']);
        $children = DocumentService::children((int) $document['id'], (int) $company['id']);
        $parent = null;
        if (!empty($document['source_document_id'])) {
            $parent = DocumentService::find((int) $document['source_document_id'], (int) $company['id']);
        }
        $canWrite = can_write_company();
        $canEdit = $canWrite && DocumentService::isEditable($document, $children);
        $balance = DocumentService::balance($document);
        $canPay = $canWrite
            && $document['type'] === 'invoice'
            && in_array($document['status'], ['sent', 'partially_paid'], true)
            && $balance > 0.004;
        $canConvert = $canWrite
            && $document['type'] === 'quotation'
            && $children === []
            && !in_array($document['status'], ['declined', 'expired'], true);

        $this->view('documents/show', [
            'title' => $document['number'],
            'company' => $company,
            'document' => $document,
            'items' => $items,
            'children' => $children,
            'parent' => $parent,
            'canEdit' => $canEdit,
            'canDelete' => $canEdit,
            'canPay' => $canPay,
            'canConvert' => $canConvert,
            'canWrite' => $canWrite,
            'balance' => $balance,
        ]);
    }

    public function edit(string $id): void
    {
        $company = require_company_writer();
        $document = $this->findDoc($id, (int) $company['id']);
        $children = DocumentService::children((int) $document['id'], (int) $company['id']);
        if (!DocumentService::isEditable($document, $children)) {
            flash('error', t('This document is linked to a payment or another document, so it can no longer be edited.'));
            redirect('/documents/' . (int) $document['id']);
        }

        $storedItems = DocumentService::items((int) $document['id']);
        $fallback = $storedItems !== [] ? $storedItems : [[
            'description' => '', 'quantity' => 1, 'unit_price' => 0, 'tax_rate' => (float) $company['default_tax_rate'],
        ]];
        $items = $this->itemsFromOld($fallback);

        $this->view('documents/form', [
            'title' => t('Edit :number', ['number' => $document['number']]),
            'company' => $company,
            'document' => $document,
            'items' => $items,
            'customers' => $this->customersForCompany((int) $company['id']),
            'isEdit' => true,
            'formAction' => url('/documents/' . (int) $document['id']),
            'type' => (string) $document['type'],
        ]);
    }

    public function update(string $id): void
    {
        $company = require_company_writer();
        $document = $this->findDoc($id, (int) $company['id']);
        $children = DocumentService::children((int) $document['id'], (int) $company['id']);
        if (!DocumentService::isEditable($document, $children)) {
            flash('error', t('This document is linked to a payment or another document, so it can no longer be edited.'));
            redirect('/documents/' . (int) $document['id']);
        }

        $type = (string) $document['type'];
        [$data, $errors] = DocumentService::validateInput($_POST, $type, (int) $company['id'], $company);
        if ($errors !== []) {
            flash_errors($errors, $_POST);
            redirect('/documents/' . (int) $document['id'] . '/edit');
        }

        try {
            DocumentService::update((int) $document['id'], $type, $data, (int) auth_id());
        } catch (Throwable $e) {
            error_log('[PowerDocs] Update document failed: ' . $e);
            flash('error', t('We could not save your changes. Please try again.'));
            flash_errors([], $_POST);
            redirect('/documents/' . (int) $document['id'] . '/edit');
        }

        flash('success', t(':number was updated.', ['number' => $document['number']]));
        redirect('/documents/' . (int) $document['id']);
    }

    public function destroy(string $id): void
    {
        $company = require_company_writer();
        $document = $this->findDoc($id, (int) $company['id']);
        $children = DocumentService::children((int) $document['id'], (int) $company['id']);
        if (!DocumentService::isEditable($document, $children) || ($document['type'] === 'receipt' && !empty($document['source_document_id']))) {
            flash('error', t('This document is linked to a payment or another document and cannot be deleted.'));
            redirect('/documents/' . (int) $document['id']);
        }

        $stmt = db()->prepare('DELETE FROM documents WHERE id = ? AND company_id = ?');
        $stmt->execute([(int) $document['id'], (int) $company['id']]);
        flash('success', t(':number was deleted.', ['number' => $document['number']]));
        redirect('/documents');
    }

    public function convertToInvoice(string $id): void
    {
        $company = require_company_writer();
        $quote = $this->findDoc($id, (int) $company['id']);
        if ($quote['type'] !== 'quotation') {
            flash('error', t('Only quotations can be converted to invoices.'));
            redirect('/documents/' . (int) $quote['id']);
        }

        try {
            $invoiceId = DocumentService::convertQuoteToInvoice((int) $quote['id'], (int) $company['id'], (int) auth_id(), $company);
        } catch (DomainException | \RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('/documents/' . (int) $quote['id']);
        }

        flash('success', t('Invoice created from :number. Review it and mark it as sent when you are ready.', ['number' => $quote['number']]));
        redirect('/documents/' . $invoiceId);
    }

    public function recordPayment(string $id): void
    {
        $company = require_company_writer();
        $invoice = $this->findDoc($id, (int) $company['id']);
        if ($invoice['type'] !== 'invoice') {
            flash('error', t('Payments can only be recorded against invoices.'));
            redirect('/documents/' . (int) $invoice['id']);
        }

        [$payment, $errors] = DocumentService::validatePayment($_POST, $invoice);
        if ($errors !== []) {
            flash('error', (string) reset($errors));
            flash_errors($errors, $_POST);
            redirect('/documents/' . (int) $invoice['id']);
        }

        try {
            $result = DocumentService::recordPayment((int) $invoice['id'], (int) $company['id'], (int) auth_id(), $company, $_POST);
        } catch (DomainException | \RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('/documents/' . (int) $invoice['id']);
        } catch (Throwable $e) {
            error_log('[PowerDocs] Record payment failed: ' . $e);
            flash('error', t('We could not record the payment. Please try again.'));
            redirect('/documents/' . (int) $invoice['id']);
        }

        flash('success', t('Payment of :amount recorded. Receipt :number was issued.', ['amount' => money($result['amount'], (string) $invoice['currency']), 'number' => $result['number']]));
        redirect('/documents/' . $result['id']);
    }

    public function printView(string $id): void
    {
        $company = require_company();
        $document = $this->findDoc($id, (int) $company['id']);
        $this->view('documents/print', [
            'title' => $document['number'] . ' · ' . $company['name'],
            'company' => $company,
            'document' => $document,
            'items' => DocumentService::items((int) $document['id']),
            'backUrl' => url('/documents/' . (int) $document['id']),
            'isPublic' => false,
        ], 'print');
    }

    public function share(string $id): void
    {
        $company = require_company_writer();
        $document = $this->findDoc($id, (int) $company['id']);
        $rotate = (string) ($_POST['rotate'] ?? '') === '1';

        if (!empty($document['public_token']) && !$rotate) {
            flash('info', t('This document already has a public share link.'));
            redirect('/documents/' . (int) $document['id']);
        }

        $token = bin2hex(random_bytes(24));
        $stmt = db()->prepare('UPDATE documents SET public_token = ?, updated_by = ?, updated_at = ? WHERE id = ? AND company_id = ?');
        $stmt->execute([$token, (int) auth_id(), now(), (int) $document['id'], (int) $company['id']]);
        flash('success', $rotate
            ? t('A new public share link was generated. The previous link no longer works.')
            : t('Public share link created. Anyone with the link can view this document.'));
        redirect('/documents/' . (int) $document['id']);
    }

    public function revokeShare(string $id): void
    {
        $company = require_company_writer();
        $document = $this->findDoc($id, (int) $company['id']);
        $stmt = db()->prepare('UPDATE documents SET public_token = NULL, updated_by = ?, updated_at = ? WHERE id = ? AND company_id = ?');
        $stmt->execute([(int) auth_id(), now(), (int) $document['id'], (int) $company['id']]);
        flash('success', t('The public share link was revoked.'));
        redirect('/documents/' . (int) $document['id']);
    }

    private function findDoc(string $id, int $companyId): array
    {
        if (!ctype_digit($id)) {
            abort(404, 'Document not found.');
        }
        $document = DocumentService::find((int) $id, $companyId);
        if (!$document) {
            abort(404, 'Document not found.');
        }
        return $document;
    }

    private function customersForCompany(int $companyId): array
    {
        $stmt = db()->prepare('SELECT id, name, email FROM customers WHERE company_id = ? ORDER BY name ASC, id ASC');
        $stmt->execute([$companyId]);
        return $stmt->fetchAll();
    }

    private function blankDocument(array $company, string $type): array
    {
        $today = today();
        if ($type === 'invoice') {
            $dueDate = add_days($today, max(0, (int) $company['default_due_days']));
        } elseif ($type === 'quotation') {
            $dueDate = add_days($today, 14);
        } else {
            $dueDate = null;
        }
        return [
            'id' => null,
            'customer_id' => null,
            'type' => $type,
            'number' => null,
            'status' => $type === 'receipt' ? 'issued' : 'draft',
            'issue_date' => $today,
            'due_date' => $dueDate,
            'currency' => (string) $company['currency'],
            'reference' => '',
            'discount' => '0.00',
            'subtotal' => 0,
            'tax_total' => 0,
            'total' => 0,
            'amount_paid' => 0,
            'payment_method' => 'bank_transfer',
            'payment_reference' => '',
            'notes' => '',
            'terms' => '',
        ];
    }

    private function itemsFromOld(array $fallback): array
    {
        $oldDescriptions = old('description', null);
        if (!is_array($oldDescriptions)) {
            return $fallback;
        }
        $oldQuantities = old('quantity', []);
        $oldPrices = old('unit_price', []);
        $oldTaxes = old('tax_rate', []);
        $items = [];
        foreach ($oldDescriptions as $i => $description) {
            $items[] = [
                'description' => (string) $description,
                'quantity' => is_array($oldQuantities) ? (string) ($oldQuantities[$i] ?? '1') : '1',
                'unit_price' => is_array($oldPrices) ? (string) ($oldPrices[$i] ?? '0') : '0',
                'tax_rate' => is_array($oldTaxes) ? (string) ($oldTaxes[$i] ?? '0') : '0',
            ];
        }
        return $items !== [] ? $items : $fallback;
    }

    private function statusOptions(): array
    {
        return [
            'draft' => t('Draft'), 'sent' => t('Sent'), 'accepted' => t('Accepted'), 'declined' => t('Declined'),
            'expired' => t('Expired'), 'partially_paid' => t('Partially paid'), 'paid' => t('Paid'),
            'issued' => t('Issued'), 'void' => t('Void'),
        ];
    }
}
