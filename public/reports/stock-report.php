<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';

function e(mixed $val): string
{
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$pdo = getPdo();

$categorySummary = $pdo->query(
    "SELECT cat.name AS category_name,
            COUNT(DISTINCT comp.id) AS sku_count,
            COALESCE(SUM(comp.stock_qty), 0) AS stock_units,
            COALESCE(SUM(comp.price * comp.stock_qty), 0) AS stock_value,
            COALESCE((
                SELECT SUM(oi.quantity)
                FROM order_items oi
                JOIN orders o ON o.id = oi.order_id
                JOIN components c2 ON c2.id = oi.component_id
                WHERE c2.category_id = cat.id AND o.status != 'cancelled'
            ), 0) AS sold_units,
            COALESCE((
                SELECT SUM(oi.quantity * oi.unit_price)
                FROM order_items oi
                JOIN orders o ON o.id = oi.order_id
                JOIN components c2 ON c2.id = oi.component_id
                WHERE c2.category_id = cat.id AND o.status != 'cancelled'
            ), 0) AS sold_revenue
     FROM categories cat
     LEFT JOIN components comp ON comp.category_id = cat.id
     GROUP BY cat.id, cat.name, cat.sort_order
     ORDER BY cat.sort_order ASC"
)->fetchAll();

$components = $pdo->query(
    'SELECT comp.sku, comp.brand, comp.model, comp.price, comp.stock_qty, cat.name AS category_name
     FROM components comp
     JOIN categories cat ON cat.id = comp.category_id
     ORDER BY cat.sort_order ASC, comp.brand ASC, comp.model ASC'
)->fetchAll();

$totalUnits = 0;
$totalStockValue = 0.0;
$totalSoldUnits = 0;
$totalSoldRevenue = 0.0;

foreach ($categorySummary as $row) {
    $totalUnits += (int)$row['stock_units'];
    $totalStockValue += (float)$row['stock_value'];
    $totalSoldUnits += (int)$row['sold_units'];
    $totalSoldRevenue += (float)$row['sold_revenue'];
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Відомість складських залишків та реалізації</title>
    <style>
        body { font-family: "Times New Roman", Times, serif; color: #000; margin: 24px auto; max-width: 960px; line-height: 1.4; }
        .toolbar { background: #f1f5f9; border: 1px solid #cbd5e1; padding: 10px 14px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; font-family: system-ui, sans-serif; }
        .btn-print { background: #2563eb; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 600; }
        h1 { font-size: 19px; text-align: center; margin: 0 0 6px; text-transform: uppercase; }
        h2 { font-size: 15px; margin: 20px 0 8px; }
        .subtitle { text-align: center; font-size: 14px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; margin-bottom: 18px; }
        th, td { border: 1px solid #000; padding: 5px 8px; }
        th { background: #efefef; text-align: center; }
        .num { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .tot-row { font-weight: bold; background: #f8f8f8; }
        .signs { display: flex; justify-content: space-between; margin-top: 32px; font-size: 14px; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
<div class="toolbar no-print">
    <span>Вихідна форма №3 · Управлінський звіт менеджера</span>
    <button type="button" class="btn-print" onclick="window.print()">Друкувати / Зберегти у PDF</button>
</div>

<h1>Зведена відомість складських залишків та реалізації комплектуючих</h1>
<div class="subtitle">Сформовано в ІС «PC-Components IS» станом на <?= e(date('d.m.Y H:i')) ?></div>

<h2>1. Аналітика залишків та обсягів реалізації за категоріями</h2>
<table>
    <thead>
    <tr>
        <th>Категорія комплектуючих</th>
        <th>Позицій у каталозі</th>
        <th>Залишок, шт.</th>
        <th>Вартість залишку, грн</th>
        <th>Реалізовано, шт.</th>
        <th>Виручка від продажів, грн</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($categorySummary as $row): ?>
        <tr>
            <td><?= e($row['category_name']) ?></td>
            <td class="center"><?= (int)$row['sku_count'] ?></td>
            <td class="center"><?= (int)$row['stock_units'] ?></td>
            <td class="num"><?= number_format((float)$row['stock_value'], 2, ',', ' ') ?></td>
            <td class="center"><?= (int)$row['sold_units'] ?></td>
            <td class="num"><?= number_format((float)$row['sold_revenue'], 2, ',', ' ') ?></td>
        </tr>
    <?php endforeach; ?>
    <tr class="tot-row">
        <td>Разом по складу</td>
        <td class="center"><?= count($components) ?></td>
        <td class="center"><?= $totalUnits ?></td>
        <td class="num"><?= number_format($totalStockValue, 2, ',', ' ') ?></td>
        <td class="center"><?= $totalSoldUnits ?></td>
        <td class="num"><?= number_format($totalSoldRevenue, 2, ',', ' ') ?></td>
    </tr>
    </tbody>
</table>

<h2>2. Попозиційна відомість складських залишків</h2>
<table>
    <thead>
    <tr>
        <th style="width: 34px;">№</th>
        <th>Артикул</th>
        <th>Категорія</th>
        <th>Бренд та модель</th>
        <th>Ціна, грн</th>
        <th>Залишок, шт.</th>
        <th>Сума, грн</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($components as $idx => $comp): ?>
        <?php $lineValue = ((float)$comp['price']) * ((int)$comp['stock_qty']); ?>
        <tr>
            <td class="center"><?= $idx + 1 ?></td>
            <td><?= e($comp['sku']) ?></td>
            <td><?= e($comp['category_name']) ?></td>
            <td><?= e($comp['brand'] . ' ' . $comp['model']) ?></td>
            <td class="num"><?= number_format((float)$comp['price'], 2, ',', ' ') ?></td>
            <td class="center"><?= (int)$comp['stock_qty'] ?></td>
            <td class="num"><?= number_format($lineValue, 2, ',', ' ') ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<div class="signs">
    <div>Звіт сформував (менеджер): Туревич Д. О. _____________</div>
    <div>Дата перевірки: «____» ______________ 2026 р.</div>
</div>
</body>
</html>