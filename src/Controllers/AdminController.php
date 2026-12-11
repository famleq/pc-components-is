<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ComponentRepository;
use App\Repositories\OrderRepository;
use InvalidArgumentException;

final class AdminController
{
    public function __construct(
        private ComponentRepository $components,
        private OrderRepository $orders
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function addComponent(array $payload): array
    {
        $categoryId = (int)($payload['category_id'] ?? 0);
        $sku = trim((string)($payload['sku'] ?? ''));
        $brand = trim((string)($payload['brand'] ?? ''));
        $model = trim((string)($payload['model'] ?? ''));
        $price = (float)($payload['price'] ?? -1);
        $stockQty = (int)($payload['stock_qty'] ?? -1);

        if ($categoryId <= 0 || $sku === '' || $brand === '' || $model === '') {
            throw new InvalidArgumentException('Вкажіть категорію, артикул (SKU), бренд і модель.');
        }
        if ($price < 0 || $stockQty < 0) {
            throw new InvalidArgumentException('Ціна та кількість на складі не можуть бути відʼємними.');
        }

        $id = $this->components->create($payload);
        return ['id' => $id, 'message' => 'Комплектуючу додано до каталогу.'];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updateComponent(int $id, array $payload): array
    {
        $price = (float)($payload['price'] ?? -1);
        $stockQty = (int)($payload['stock_qty'] ?? -1);

        if ($price < 0 || $stockQty < 0) {
            throw new InvalidArgumentException('Ціна та залишок мають бути невідʼємними числами.');
        }

        $updated = $this->components->updateStockAndPrice($id, $price, $stockQty);
        if (!$updated) {
            throw new InvalidArgumentException("Комплектуючу з ID {$id} не знайдено.");
        }

        return ['id' => $id, 'price' => $price, 'stock_qty' => $stockQty];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updateOrderStatus(int $orderId, array $payload): array
    {
        $status = trim((string)($payload['status'] ?? ''));
        $updated = $this->orders->updateStatus($orderId, $status);

        if (!$updated) {
            throw new InvalidArgumentException("Замовлення №{$orderId} не знайдено.");
        }

        return ['id' => $orderId, 'status' => $status];
    }
}