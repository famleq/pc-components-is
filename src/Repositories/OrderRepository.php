<?php
declare(strict_types=1);

namespace App\Repositories;

use InvalidArgumentException;
use PDO;
use Throwable;

final class OrderRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function getAll(): array
    {
        $orders = $this->pdo->query(
            'SELECT id, user_id, customer_name, customer_phone, customer_email, delivery_address, status, total_amount, created_at
             FROM orders ORDER BY id DESC'
        )->fetchAll();

        $itemStmt = $this->pdo->prepare(
            'SELECT oi.component_id, oi.quantity, oi.unit_price, comp.sku, comp.brand, comp.model, cat.name AS category_name
             FROM order_items oi
             JOIN components comp ON comp.id = oi.component_id
             JOIN categories cat ON cat.id = comp.category_id
             WHERE oi.order_id = ?'
        );

        foreach ($orders as &$order) {
            $itemStmt->execute([$order['id']]);
            $order['items'] = $itemStmt->fetchAll();
        }

        return $orders;
    }

    /**
     * @param array<string, mixed> $customer
     * @param list<array{component_id: int, quantity: int}> $items
     * @return array<string, mixed>
     */
    public function create(array $customer, array $items, ?int $userId = 2): array
    {
        $this->pdo->beginTransaction();
        try {
            $selectComp = $this->pdo->prepare('SELECT id, brand, model, price, stock_qty FROM components WHERE id = ?');
            $updateStock = $this->pdo->prepare('UPDATE components SET stock_qty = stock_qty - ? WHERE id = ?');

            $resolvedLines = [];
            $totalAmount = 0.0;

            foreach ($items as $item) {
                $compId = (int)$item['component_id'];
                $qty = max(1, (int)$item['quantity']);

                $selectComp->execute([$compId]);
                $comp = $selectComp->fetch();

                if ($comp === false) {
                    throw new InvalidArgumentException("Комплектуючу з ID {$compId} не знайдено.");
                }
                if ((int)$comp['stock_qty'] < $qty) {
                    throw new InvalidArgumentException(sprintf(
                        'Недостатньо товару «%s %s» на складі (доступно: %d шт.).',
                        $comp['brand'],
                        $comp['model'],
                        (int)$comp['stock_qty']
                    ));
                }

                $unitPrice = (float)$comp['price'];
                $totalAmount += $unitPrice * $qty;

                $resolvedLines[] = [
                    'component_id' => $compId,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                ];

                $updateStock->execute([$qty, $compId]);
            }

            $totalAmount = round($totalAmount, 2);

            $insertOrder = $this->pdo->prepare(
                'INSERT INTO orders (user_id, customer_name, customer_phone, customer_email, delivery_address, status, total_amount)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $insertOrder->execute([
                $userId,
                $customer['customer_name'],
                $customer['customer_phone'],
                $customer['customer_email'],
                $customer['delivery_address'],
                'new',
                $totalAmount,
            ]);

            $orderId = (int)$this->pdo->lastInsertId();

            $insertItem = $this->pdo->prepare(
                'INSERT INTO order_items (order_id, component_id, quantity, unit_price) VALUES (?, ?, ?, ?)'
            );
            foreach ($resolvedLines as $line) {
                $insertItem->execute([$orderId, $line['component_id'], $line['quantity'], $line['unit_price']]);
            }

            $this->pdo->commit();

            return [
                'id' => $orderId,
                'status' => 'new',
                'total_amount' => $totalAmount,
            ];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function updateStatus(int $orderId, string $newStatus): bool
    {
        $allowed = ['new', 'confirmed', 'shipped', 'cancelled'];
        if (!in_array($newStatus, $allowed, true)) {
            throw new InvalidArgumentException('Некоректний статус замовлення.');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT status FROM orders WHERE id = ?');
            $stmt->execute([$orderId]);
            $current = $stmt->fetchColumn();

            if ($current === false) {
                $this->pdo->rollBack();
                return false;
            }
            if ($current === 'cancelled' && $newStatus !== 'cancelled') {
                throw new InvalidArgumentException('Скасоване замовлення не можна повернути в роботу.');
            }

            if ($current !== 'cancelled' && $newStatus === 'cancelled') {
                $itemsStmt = $this->pdo->prepare('SELECT component_id, quantity FROM order_items WHERE order_id = ?');
                $itemsStmt->execute([$orderId]);
                $restoreStmt = $this->pdo->prepare('UPDATE components SET stock_qty = stock_qty + ? WHERE id = ?');

                foreach ($itemsStmt->fetchAll() as $row) {
                    $restoreStmt->execute([(int)$row['quantity'], (int)$row['component_id']]);
                }
            }

            $upd = $this->pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $upd->execute([$newStatus, $orderId]);

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}