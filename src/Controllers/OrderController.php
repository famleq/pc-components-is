<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\OrderRepository;
use InvalidArgumentException;

final class OrderController
{
    public function __construct(private OrderRepository $orders)
    {
    }

    /** @return list<array<string, mixed>> */
    public function index(): array
    {
        return $this->orders->getAll();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function store(array $payload): array
    {
        $name = trim((string)($payload['customer_name'] ?? ''));
        $phone = trim((string)($payload['customer_phone'] ?? ''));
        $email = trim((string)($payload['customer_email'] ?? ''));
        $address = trim((string)($payload['delivery_address'] ?? ''));

        if ($name === '' || $phone === '' || $email === '' || $address === '') {
            throw new InvalidArgumentException('Заповніть ПІБ, телефон, email та адресу доставки.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Вкажіть коректну електронну пошту.');
        }

        $rawItems = $payload['items'] ?? [];
        if (!is_array($rawItems) || $rawItems === []) {
            throw new InvalidArgumentException('Кошик порожній.');
        }

        $grouped = [];
        foreach ($rawItems as $row) {
            if (!is_array($row) || empty($row['component_id'])) {
                continue;
            }
            $id = (int)$row['component_id'];
            $grouped[$id] = ($grouped[$id] ?? 0) + max(1, (int)($row['quantity'] ?? 1));
        }

        if ($grouped === []) {
            throw new InvalidArgumentException('Не передано жодної дійсної позиції замовлення.');
        }

        $normalized = [];
        foreach ($grouped as $componentId => $quantity) {
            $normalized[] = [
                'component_id' => $componentId,
                'quantity' => $quantity,
            ];
        }

        return $this->orders->create([
            'customer_name' => $name,
            'customer_phone' => $phone,
            'customer_email' => $email,
            'delivery_address' => $address,
        ], $normalized);
    }
}