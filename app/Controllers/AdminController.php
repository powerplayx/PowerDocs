<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\DocumentService;

/**
 * Read-only cross-company document browser for Platform Administrators.
 * This role is system-wide and is granted with users.is_admin = 1.
 */
final class AdminController extends Controller
{
    public function index(): void
    {
        require_platform_admin();
        $pdo = db();

        $q = trim((string) ($_GET['q'] ?? ''));
        $companyId = (int) (filter_var($_GET['company_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $type = (string) ($_GET['type'] ?? 'all');
        if (!in_array($type, DocumentService::TYPES, true)) {
            $type = 'all';
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 15;

        $where = ['1 = 1'];
        $params = [];
        if ($type !== 'all') {
            $where[] = 'd.type = ?';
            $params[] = $type;
        }
        if ($companyId > 0) {
            $where[] = 'd.company_id = ?';
            $params[] = $companyId;
        }
        if ($q !== '') {
            $where[] = '(d.number LIKE ? OR d.reference LIKE ? OR c.name LIKE ? OR co.name LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $whereSql = implode(' AND ', $where);
        $fromSql = 'FROM documents d
                    INNER JOIN companies co ON co.id = d.company_id
                    LEFT JOIN customers c ON c.id = d.customer_id';

        $stmt = $pdo->prepare('SELECT COUNT(*) ' . $fromSql . ' WHERE ' . $whereSql);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;

        $stmt = $pdo->prepare(
            "SELECT d.*, co.name AS company_name, c.name AS customer_name
             {$fromSql}
             WHERE {$whereSql}
             ORDER BY d.issue_date DESC, d.id DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);
        $documents = $stmt->fetchAll();

        $companies = $pdo->query('SELECT id, name, currency FROM companies ORDER BY name ASC, id ASC')->fetchAll();
        $totalDocuments = (int) $pdo->query('SELECT COUNT(*) FROM documents')->fetchColumn();

        $queryParams = array_filter([
            'q' => $q,
            'company_id' => $companyId > 0 ? $companyId : '',
            'type' => $type !== 'all' ? $type : '',
        ], static fn ($v): bool => $v !== '' && $v !== null);

        $this->view('admin/documents', [
            'title' => t('All company documents'),
            'documents' => $documents,
            'companies' => $companies,
            'activeCompanyId' => $companyId,
            'activeType' => $type,
            'q' => $q,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'queryParams' => $queryParams,
            'companyCount' => count($companies),
            'totalDocuments' => $totalDocuments,
        ]);
    }

    public function show(string $id): void
    {
        require_platform_admin();
        [$document, $company] = $this->resolveDocument($id);
        $this->view('admin/document', [
            'title' => $document['number'] . ' · ' . $company['name'],
            'document' => $document,
            'company' => $company,
            'items' => DocumentService::items((int) $document['id']),
            'children' => DocumentService::children((int) $document['id'], (int) $company['id']),
            'parent' => !empty($document['source_document_id'])
                ? DocumentService::find((int) $document['source_document_id'], (int) $company['id'])
                : null,
        ]);
    }

    public function printView(string $id): void
    {
        require_platform_admin();
        [$document, $company] = $this->resolveDocument($id);
        $this->view('documents/print', [
            'title' => $document['number'] . ' · ' . $company['name'],
            'company' => $company,
            'document' => $document,
            'items' => DocumentService::items((int) $document['id']),
            'backUrl' => url('/admin/documents/' . (int) $document['id']),
            'isPublic' => false,
        ], 'print');
    }

    /**
     * @return array{0: array<string,mixed>, 1: array<string,mixed>}
     */
    private function resolveDocument(string $id): array
    {
        if (!ctype_digit($id)) {
            abort(404, 'Document not found.');
        }
        $document = DocumentService::find((int) $id);
        if (!$document) {
            abort(404, 'Document not found.');
        }
        $stmt = db()->prepare('SELECT * FROM companies WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $document['company_id']]);
        $company = $stmt->fetch();
        if (!$company) {
            abort(404, 'The company for this document no longer exists.');
        }
        return [$document, $company];
    }
}
