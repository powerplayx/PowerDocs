<?php
declare(strict_types=1);

namespace App\Services;

final class CompanyService
{
    public static function createCompany(int $userId, string $name, array $options = []): int
    {
        $pdo = db();
        $now = now();
        $currency = strtoupper((string) ($options['currency'] ?? 'USD'));
        if (!array_key_exists($currency, supported_currencies())) {
            $currency = 'USD';
        }

        $stmt = $pdo->prepare(
            'INSERT INTO companies
                (name, currency, quotation_prefix, invoice_prefix, receipt_prefix, default_tax_rate, default_due_days, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $name,
            $currency,
            self::normalizePrefix((string) ($options['quotation_prefix'] ?? 'QUO')),
            self::normalizePrefix((string) ($options['invoice_prefix'] ?? 'INV')),
            self::normalizePrefix((string) ($options['receipt_prefix'] ?? 'REC')),
            (float) ($options['default_tax_rate'] ?? 0),
            max(0, (int) ($options['default_due_days'] ?? 30)),
            $now,
            $now,
        ]);
        $companyId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare('INSERT INTO company_members (company_id, user_id, role, created_at) VALUES (?, ?, ?, ?)');
        $stmt->execute([$companyId, $userId, 'owner', $now]);

        return $companyId;
    }

    public static function normalizePrefix(string $value): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', trim($value)));
    }

    public static function membership(int $companyId, int $userId): ?array
    {
        $stmt = db()->prepare('SELECT * FROM company_members WHERE company_id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$companyId, $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
