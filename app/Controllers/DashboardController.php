<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $company = require_company();
        $pdo = db();
        $companyId = (int) $company['id'];
        $currency = (string) $company['currency'];

        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(total - amount_paid), 0) AS outstanding, COUNT(*) AS unpaid_count,
                    COALESCE(SUM(CASE WHEN due_date IS NOT NULL AND due_date < ? THEN total - amount_paid ELSE 0 END), 0) AS overdue_amount,
                    SUM(CASE WHEN due_date IS NOT NULL AND due_date < ? THEN 1 ELSE 0 END) AS overdue_count
             FROM documents
             WHERE company_id = ? AND type = 'invoice' AND status IN ('sent', 'partially_paid')
               AND currency = ? AND total > amount_paid"
        );
        $stmt->execute([today(), today(), $companyId, $currency]);
        $invoiceStats = $stmt->fetch() ?: ['outstanding' => 0, 'unpaid_count' => 0, 'overdue_amount' => 0, 'overdue_count' => 0];

        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(total), 0), COUNT(*)
             FROM documents
             WHERE company_id = ? AND type = 'receipt' AND status = 'issued' AND currency = ? AND issue_date BETWEEN ? AND ?"
        );
        $stmt->execute([$companyId, $currency, $monthStart, $monthEnd]);
        $receivedRow = $stmt->fetch(\PDO::FETCH_NUM) ?: [0, 0];
        $receivedThisMonth = (float) $receivedRow[0];
        $receiptsThisMonth = (int) $receivedRow[1];

        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS open_count, COALESCE(SUM(d.total), 0) AS open_value
             FROM documents d
             WHERE d.company_id = ? AND d.type = 'quotation' AND d.status IN ('draft', 'sent', 'accepted')
               AND d.currency = ?
               AND NOT EXISTS (
                   SELECT 1 FROM documents child
                   WHERE child.source_document_id = d.id AND child.type = 'invoice'
               )"
        );
        $stmt->execute([$companyId, $currency]);
        $quoteStats = $stmt->fetch() ?: ['open_count' => 0, 'open_value' => 0];

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE company_id = ?');
        $stmt->execute([$companyId]);
        $customerCount = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM documents WHERE company_id = ?');
        $stmt->execute([$companyId]);
        $documentCount = (int) $stmt->fetchColumn();

        // Six-month invoiced trend for the company's base currency.
        $months = [];
        $start = new \DateTimeImmutable('first day of this month');
        for ($i = 5; $i >= 0; $i--) {
            $m = $start->modify('-' . $i . ' months');
            $months[$m->format('Y-m')] = [
                'label' => localized_month((int) $m->format('n'), true),
                'full' => localized_month((int) $m->format('n'), false) . ' ' . localized_date_year($m),
                'total' => 0.0,
            ];
        }
        $firstMonth = array_key_first($months) . '-01';
        $stmt = $pdo->prepare(
            "SELECT DATE_FORMAT(issue_date, '%Y-%m') AS ym, COALESCE(SUM(total), 0) AS total
             FROM documents
             WHERE company_id = ? AND type = 'invoice' AND status NOT IN ('draft', 'void')
               AND currency = ? AND issue_date >= ?
             GROUP BY DATE_FORMAT(issue_date, '%Y-%m')"
        );
        $stmt->execute([$companyId, $currency, $firstMonth]);
        foreach ($stmt->fetchAll() as $row) {
            if (isset($months[$row['ym']])) {
                $months[$row['ym']]['total'] = (float) $row['total'];
            }
        }
        $monthTotals = array_values(array_map(static fn (array $m): float => $m['total'], $months));
        $chartMax = max(1.0, ...$monthTotals);
        foreach ($months as &$month) {
            $month['height'] = $month['total'] > 0 ? max(5, (int) round(($month['total'] / $chartMax) * 100)) : 0;
        }
        unset($month);
        $chartTotal = array_sum(array_map(static fn (array $m): float => $m['total'], $months));

        $stmt = $pdo->prepare(
            "SELECT d.id, d.type, d.number, d.status, d.issue_date, d.due_date, d.total, d.amount_paid, d.currency,
                    c.name AS customer_name
             FROM documents d
             LEFT JOIN customers c ON c.id = d.customer_id
             WHERE d.company_id = ?
             ORDER BY d.created_at DESC, d.id DESC
             LIMIT 6"
        );
        $stmt->execute([$companyId]);
        $recentDocuments = $stmt->fetchAll();

        $stmt = $pdo->prepare(
            "SELECT d.id, d.type, d.number, d.status, d.issue_date, d.due_date, d.total, d.amount_paid, d.currency,
                    c.name AS customer_name
             FROM documents d
             LEFT JOIN customers c ON c.id = d.customer_id
             WHERE d.company_id = ? AND d.type = 'invoice' AND d.status IN ('sent', 'partially_paid')
               AND d.currency = ? AND d.total > d.amount_paid
             ORDER BY (d.due_date IS NULL), d.due_date ASC, d.id DESC
             LIMIT 5"
        );
        $stmt->execute([$companyId, $currency]);
        $outstandingInvoices = $stmt->fetchAll();

        $this->view('dashboard', [
            'title' => t('Dashboard'),
            'company' => $company,
            'invoiceStats' => $invoiceStats,
            'receivedThisMonth' => $receivedThisMonth,
            'receiptsThisMonth' => $receiptsThisMonth,
            'quoteStats' => $quoteStats,
            'customerCount' => $customerCount,
            'documentCount' => $documentCount,
            'months' => $months,
            'chartTotal' => $chartTotal,
            'recentDocuments' => $recentDocuments,
            'outstandingInvoices' => $outstandingInvoices,
        ]);
    }
}
