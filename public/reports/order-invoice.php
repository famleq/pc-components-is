<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';

function e(mixed $val): string
{
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$pdo = getPdo();
$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($orderId <= 0) {
    $orderId = (int)$pdo->query('SELECT id FROM orders ORDER BY id DESC LIMIT 1')->fetchColumn();
}

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if ($order === false) {
    http_response_code(404);
    exit('Замовлення не знайдено в базі даних.');
}

$itemsStmt = $pdo->prepare(
    'SELECT oi.quantity, oi.unit_price, comp.sku, comp.brand, comp.model, cat.name AS category_name
     FROM order_items oi
     JOIN components comp ON comp.id = oi.component_id
     JOIN categories cat ON cat.id = comp.category_id
     WHERE oi.order_id = ?
     ORDER BY oi.id ASC'
);
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();

$statusMap = [
    'new' => 'Нове (очікує підтвердження)',
    'confirmed' => 'Підтверджено менеджером',
    'shipped' => 'Відправлено замовнику',
    'cancelled' => 'Скасовано',
];
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Бланк замовлення №<?= (int)$order['id'] ?></title>
    <style>
        body { font-family: "Times New Roman", Times, serif; color: #000; margin: 24px auto; max-width: 900px; line-height: 1.4; }
        .toolbar { background: #f1f5f9; border: 1px solid #cbd5e1; padding: 10px 14px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; font-family: system-ui, sans-serif; }
        .btn-print { background: #2563eb; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 600; }
        h1 { font-size: 20px; text-align: center; margin: 0 0 6px; text-transform: uppercase; }
        .subtitle { text-align: center; font-size: 14px; margin-bottom: 18px; }
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 14px; }
        .info-table td { padding: 6px 8px; border: 1px solid #444; vertical-align: top; }
        .items-table { width: 100%; border-collapse: collapse; font-size: 14px; margin-bottom: 18px; }
        .items-table th, .items-table td { border: 1px solid #000; padding: 6px 8px; }
        .items-table th { background: #efefef; text-align: center; }
        .num { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .total-line { text-align: right; font-size: 16px; margin-bottom: 32px; }
        .signs { display: flex; justify-content: space-between; margin-top: 40px; font-size: 14px; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
<div class="toolbar no-print">
    <span>Вихідна форма №2 · Бланк замовлення покупця</span>
    <button type="button" class="btn-print" onclick="window.print()">Друкувати / Зберегти у PDF</button>
</div>

<h1>Бланк замовлення (видаткова накладна) №<?= (int)$order['id'] ?></h1>
<div class="subtitle">від <?= e($order['created_at']) ?> · Статус: <?= e($statusMap[$order['status']] ?? (string)$order['status']) ?></div>

<table class="info-table">
    <tr>
        <td style="width: 50%;">
            <strong>Постачальник:</strong><br>
            Інтернет-магазин комплектуючих «PC-Components IS»<br>
            м. Львів, вул. Степана Бандери, 12
        </td>
        <td style="width: 50%;">
            <strong>Отримувач:</strong> <?= e($order['customer_name']) ?><br>
            <strong>Телефон:</strong> <?= e($order['customer_phone']) ?><br>
            <strong>Email:</strong> <?= e($order['customer_email']) ?><br>
            <strong>Адреса доставки:</strong> <?= e($order['delivery_address']) ?>
        </td>
    </tr>
</table>

<table class="items-table">
    <thead>
    <tr>
        <th style="width: 36px;">№</th>
        <th>Артикул</th>
        <th>Категорія</th>
        <th>Найменування товару</th>
        <th style="width: 65px;">К-сть</th>
        <th>Ціна, грн</th>
        <th>Сума, грн</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($items as $idx => $item): ?>
        <?php $sum = ((float)$item['unit_price']) * ((int)$item['quantity']); ?>
        <tr>
            <td class="center"><?= $idx + 1 ?></td>
            <td><?= e($item['sku']) ?></td>
            <td><?= e($item['category_name']) ?></td>
            <td><?= e($item['brand'] . ' ' . $item['model']) ?></td>
            <td class="center"><?= (int)$item['quantity'] ?></td>
            <td class="num"><?= number_format((float)$item['unit_price'], 2, ',', ' ') ?></td>
            <td class="num"><?= number_format($sum, 2, ',', ' ') ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<div class="total-line">
    <strong>Разом до сплати: <?= number_format((float)$order['total_amount'], 2, ',', ' ') ?> грн</strong>
</div>

<div class="signs">
    <div>Відпустив (менеджер): _______________________</div>
    <div>Отримав (покупець): _______________________</div>
</div>
</body>
</html>