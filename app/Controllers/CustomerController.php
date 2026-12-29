<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class CustomerController extends Controller
{
    public function index(): void
    {
        $company = require_company();
        $companyId = (int) $company['id'];
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 12;

        $where = ['c.company_id = ?'];
        $params = [$companyId];
        if ($q !== '') {
            $where[] = '(c.name LIKE ? OR c.contact_person LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $whereSql = implode(' AND ', $where);

        $stmt = db()->prepare('SELECT COUNT(*) FROM customers c WHERE ' . $whereSql);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT c.*,
                       (SELECT COUNT(*) FROM documents d WHERE d.customer_id = c.id) AS document_count,
                       (SELECT COALESCE(SUM(CASE WHEN d.type = 'invoice' AND d.status NOT IN ('draft', 'void') AND d.currency = ?
                                                   THEN GREATEST(d.total - d.amount_paid, 0) ELSE 0 END), 0)
                        FROM documents d WHERE d.customer_id = c.id) AS outstanding
                FROM customers c
                WHERE {$whereSql}
                ORDER BY c.name ASC, c.id ASC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = db()->prepare($sql);
        $stmt->execute(array_merge([(string) $company['currency']], $params));
        $customers = $stmt->fetchAll();

        $this->view('customers/index', [
            'title' => t('Customers'),
            'company' => $company,
            'customers' => $customers,
            'q' => $q,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'queryParams' => array_filter(['q' => $q], static fn ($v) => $v !== ''),
        ]);
    }

    public function create(): void
    {
        $company = require_company_writer();
        $this->view('customers/form', [
            'title' => t('Add customer'),
            'company' => $company,
            'customer' => null,
        ]);
    }

    public function store(): void
    {
        $company = require_company_writer();
        [$data, $errors] = $this->validate($_POST);
        if ($errors !== []) {
            flash_errors($errors, $_POST);
            redirect('/customers/create');
        }
        $now = now();
        $stmt = db()->prepare(
            'INSERT INTO customers
                (company_id, name, contact_person, email, phone, billing_address, city, state, postal_code, country, tax_id, notes, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $company['id'], $data['name'], $data['contact_person'], $data['email'], $data['phone'],
            $data['billing_address'], $data['city'], $data['state'], $data['postal_code'], $data['country'],
            $data['tax_id'], $data['notes'], $now, $now,
        ]);
        flash('success', t(':name was added to your customers.', ['name' => $data['name']]));
        redirect('/customers');
    }

    public function edit(string $id): void
    {
        $company = require_company_writer();
        $customer = $this->findCustomer($id, (int) $company['id']);
        $this->view('customers/form', [
            'title' => t('Edit customer'),
            'company' => $company,
            'customer' => $customer,
        ]);
    }

    public function update(string $id): void
    {
        $company = require_company_writer();
        $customer = $this->findCustomer($id, (int) $company['id']);
        [$data, $errors] = $this->validate($_POST);
        if ($errors !== []) {
            flash_errors($errors, $_POST);
            redirect('/customers/' . (int) $customer['id'] . '/edit');
        }

        $stmt = db()->prepare(
            'UPDATE customers SET
                name = :name, contact_person = :contact_person, email = :email, phone = :phone,
                billing_address = :billing_address, city = :city, state = :state, postal_code = :postal_code,
                country = :country, tax_id = :tax_id, notes = :notes, updated_at = :updated_at
             WHERE id = :id AND company_id = :company_id'
        );
        $stmt->execute([
            'name' => $data['name'],
            'contact_person' => $data['contact_person'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'billing_address' => $data['billing_address'],
            'city' => $data['city'],
            'state' => $data['state'],
            'postal_code' => $data['postal_code'],
            'country' => $data['country'],
            'tax_id' => $data['tax_id'],
            'notes' => $data['notes'],
            'updated_at' => now(),
            'id' => (int) $customer['id'],
            'company_id' => (int) $company['id'],
        ]);
        flash('success', t(':name was updated.', ['name' => $data['name']]));
        redirect('/customers');
    }

    public function destroy(string $id): void
    {
        $company = require_company_writer();
        $customer = $this->findCustomer($id, (int) $company['id']);
        $stmt = db()->prepare('SELECT COUNT(*) FROM documents WHERE customer_id = ? AND company_id = ?');
        $stmt->execute([(int) $customer['id'], (int) $company['id']]);
        if ((int) $stmt->fetchColumn() > 0) {
            flash('error', t(':name has documents linked to them and cannot be deleted. You can edit the customer instead.', ['name' => $customer['name']]));
            redirect('/customers');
        }
        $stmt = db()->prepare('DELETE FROM customers WHERE id = ? AND company_id = ?');
        $stmt->execute([(int) $customer['id'], (int) $company['id']]);
        flash('success', t(':name was deleted.', ['name' => $customer['name']]));
        redirect('/customers');
    }

    private function findCustomer(string $id, int $companyId): array
    {
        if (!ctype_digit($id)) {
            abort(404, 'Customer not found.');
        }
        $stmt = db()->prepare('SELECT * FROM customers WHERE id = ? AND company_id = ? LIMIT 1');
        $stmt->execute([(int) $id, $companyId]);
        $customer = $stmt->fetch();
        if (!$customer) {
            abort(404, 'Customer not found.');
        }
        return $customer;
    }

    /**
     * @return array{0: array<string,?string>, 1: array<string,string>}
     */
    private function validate(array $post): array
    {
        $fields = [
            'name' => [2, 160, t('Customer name')],
            'contact_person' => [0, 120, t('Contact person')],
            'email' => [0, 190, t('Email')],
            'phone' => [0, 50, t('Phone')],
            'billing_address' => [0, 255, t('Billing address')],
            'city' => [0, 100, t('City')],
            'state' => [0, 100, t('State / region')],
            'postal_code' => [0, 30, t('Postal code')],
            'country' => [0, 100, t('Country')],
            'tax_id' => [0, 80, t('Tax ID')],
            'notes' => [0, 2000, t('Notes')],
        ];
        $data = [];
        $errors = [];
        foreach ($fields as $field => [$min, $max, $label]) {
            $value = trim((string) ($post[$field] ?? ''));
            $length = mb_strlen($value);
            if ($length < $min || $length > $max) {
                $errors[$field] = $min > 0
                    ? t(':label must be between :min and :max characters.', ['label' => $label, 'min' => $min, 'max' => $max])
                    : t(':label must be no more than :max characters.', ['label' => $label, 'max' => $max]);
            }
            $data[$field] = $value === '' ? null : $value;
        }
        if ($data['name'] === null) {
            $errors['name'] = t('Enter the customer name.');
        }
        if ($data['email'] !== null && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = t('Enter a valid email address or leave it blank.');
        }
        return [$data, $errors];
    }
}
