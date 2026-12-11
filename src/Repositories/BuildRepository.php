<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;
use Throwable;

final class BuildRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function getAll(): array
    {
        $builds = $this->pdo->query(
            'SELECT id, user_id, title, total_price, estimated_wattage, is_compatible, created_at
             FROM builds ORDER BY id DESC'
        )->fetchAll();

        $itemStmt = $this->pdo->prepare(
            'SELECT bi.component_id, bi.quantity, comp.brand, comp.model, comp.price, cat.slug AS category_slug, cat.name AS category_name
             FROM build_items bi
             JOIN components comp ON comp.id = bi.component_id
             JOIN categories cat ON cat.id = comp.category_id
             WHERE bi.build_id = ?'
        );

        foreach ($builds as &$build) {
            $itemStmt->execute([$build['id']]);
            $build['items'] = $itemStmt->fetchAll();
        }

        return $builds;
    }

    /**
     * @param list<array{component_id: int, quantity: int}> $items
     * @param array<string, mixed> $evaluation
     */
    public function create(string $title, array $items, array $evaluation, ?int $userId = 2): int
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO builds (user_id, title, total_price, estimated_wattage, is_compatible)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $title,
                $evaluation['total_price'],
                $evaluation['estimated_wattage'],
                $evaluation['is_compatible'] ? 1 : 0,
            ]);

            $buildId = (int)$this->pdo->lastInsertId();

            $itemStmt = $this->pdo->prepare(
                'INSERT INTO build_items (build_id, component_id, quantity) VALUES (?, ?, ?)'
            );
            foreach ($items as $item) {
                $itemStmt->execute([$buildId, $item['component_id'], $item['quantity']]);
            }

            $this->pdo->commit();
            return $buildId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}