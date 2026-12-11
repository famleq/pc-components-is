<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ComponentRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function getCategories(): array
    {
        $stmt = $this->pdo->query('SELECT id, slug, name, sort_order FROM categories ORDER BY sort_order ASC');
        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function findAll(array $filters = []): array
    {
        $sql = 'SELECT comp.*, cat.slug AS category_slug, cat.name AS category_name
                FROM components comp
                JOIN categories cat ON cat.id = comp.category_id
                WHERE 1=1';
        $params = [];

        if (!empty($filters['category'])) {
            $sql .= ' AND cat.slug = ?';
            $params[] = (string)$filters['category'];
        }
        if (!empty($filters['brand'])) {
            $sql .= ' AND comp.brand = ?';
            $params[] = (string)$filters['brand'];
        }
        if (!empty($filters['socket'])) {
            $sql .= ' AND comp.socket LIKE ?';
            $params[] = '%' . (string)$filters['socket'] . '%';
        }
        if (!empty($filters['ram_type'])) {
            $sql .= ' AND comp.ram_type = ?';
            $params[] = (string)$filters['ram_type'];
        }
        if (!empty($filters['max_price'])) {
            $sql .= ' AND comp.price <= ?';
            $params[] = (float)$filters['max_price'];
        }
        if (!empty($filters['in_stock'])) {
            $sql .= ' AND comp.stock_qty > 0';
        }
        if (!empty($filters['search'])) {
            $sql .= ' AND (comp.brand LIKE ? OR comp.model LIKE ? OR comp.sku LIKE ?)';
            $term = '%' . (string)$filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $sql .= ' ORDER BY cat.sort_order ASC, comp.price ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @param list<int> $ids
     * @return list<array<string, mixed>>
     */
    public function findByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT comp.*, cat.slug AS category_slug, cat.name AS category_name
                FROM components comp
                JOIN categories cat ON cat.id = comp.category_id
                WHERE comp.id IN ({$placeholders})";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($ids);
        return $stmt->fetchAll();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO components (
                category_id, sku, brand, model, price, stock_qty,
                socket, ram_type, form_factor, tdp_watts,
                psu_wattage, length_mm, height_mm, capacity_gb, description
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            (int)$data['category_id'],
            trim((string)$data['sku']),
            trim((string)$data['brand']),
            trim((string)$data['model']),
            (float)$data['price'],
            (int)$data['stock_qty'],
            $this->nullableString($data['socket'] ?? null),
            $this->nullableString($data['ram_type'] ?? null),
            $this->nullableString($data['form_factor'] ?? null),
            max(0, (int)($data['tdp_watts'] ?? 0)),
            $this->nullablePositiveInt($data['psu_wattage'] ?? null),
            $this->nullablePositiveInt($data['length_mm'] ?? null),
            $this->nullablePositiveInt($data['height_mm'] ?? null),
            $this->nullablePositiveInt($data['capacity_gb'] ?? null),
            $this->nullableString($data['description'] ?? null),
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function updateStockAndPrice(int $id, float $price, int $stockQty): bool
    {
        $stmt = $this->pdo->prepare('UPDATE components SET price = ?, stock_qty = ? WHERE id = ?');
        $stmt->execute([$price, $stockQty, $id]);
        return $stmt->rowCount() > 0;
    }

    private function nullableString(mixed $value): ?string
    {
        $trimmed = trim((string)($value ?? ''));
        return $trimmed === '' ? null : $trimmed;
    }

    private function nullablePositiveInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $intVal = (int)$value;
        return $intVal > 0 ? $intVal : null;
    }
}