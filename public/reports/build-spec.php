<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';

function e(mixed $val): string
{
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$pdo = getPdo();
$buildId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($buildId <= 0) {
    $buildId = (int)$pdo->query('SELECT id FROM builds ORDER BY id DESC LIMIT 1')->fetchColumn();
}

$stmt = $pdo->prepare(
    'SELECT b.*, u.full_name AS author_name
     FROM builds b
     LEFT JOIN users u ON u.id = b.user_id
     WHERE b.id = ?'
);
$stmt->execute([$buildId]);
$build = $stmt->fetch();

if ($build === false) {
    http_response_code(404);
    exit('Збірку не знайдено в базі даних.');
}

$itemsStmt = $pdo->prepare(
    'SELECT bi.quantity, comp.sku, comp.brand, comp.model, comp.price,
            comp.socket, comp.ram_type, comp.form_factor, comp.tdp_watts,
            comp.psu_wattage, comp.capacity_gb, cat.name AS category_name
     FROM build_items bi
     JOIN components comp ON comp.id = bi.component_id
     JOIN categories cat ON cat.id = comp.category_id
     WHERE bi.build_id = ?
     ORDER BY cat.sort_order ASC'
);
$itemsStmt->execute([$buildId]);
$items = $itemsStmt->fetchAll();

$recommendedPsu = (int)ceil(((int)$build['estimated_wattage']) * 1.3);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Специфікація збірки ПК №<?= (int)$build['id'] ?></title>
    <style>
        body { font-family: "Times New Roman", Times, serif; color: #000; margin: 24px auto; max-width: 900px; line-height: 1.4; }
        .toolbar { background: #f1f5f9; border: 1px solid #cbd5e1; padding: 10px 14px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; font-family: system-ui, sans-serif; }
        .btn-print { background: #2563eb; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 600; }
        h1 { font-size: 20px; text-align: center; margin: 0 0 6px; text-transform: uppercase; }
        .subtitle { text-align: center; font-size: 14px; margin-bottom: 18px; }
        .meta-grid { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 14px; }
        .meta-grid td { padding: 5px 8px; border: 1px solid #444; }
        .spec-table { width: 100%; border-collapse: collapse; font-size: 13.5px; margin-bottom: 18px; }
        .spec-table th, .spec-table td { border: 1px solid #000; padding: 6px 8px; text-align: left; }
        .spec-table th { background: #efefef; text-align: center; }
        .num { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .summary-box { text-align: right; font-size: 15px; margin-bottom: 28px; }
        .signs { display: flex; justify-content: space-between; margin-top: 36px; font-size: 14px; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
<div class="toolbar no-print">
    <span>Вихідна форма №1 · Специфікація конфігурації ПК</span>
    <button type="button" class="btn-print" onclick="window.print()">Друкувати / Зберегти у PDF</button>
</div>

<h1>Специфікація конфігурації персонального компʼютера №<?= (int)$build['id'] ?></h1>
<div class="subtitle">Інформаційна система «PC-Components IS» · Дата формування: <?= e(date('d.m.Y H:i')) ?></div>

<table class="meta-grid">
    <tr>
        <td><strong>Назва конфігурації:</strong> <?= e($build['title']) ?></td>
        <td><strong>Дата створення:</strong> <?= e($build['created_at']) ?></td>
    </tr>
    <tr>
        <td><strong>Замовник / автор:</strong> <?= e($build['author_name'] ?: 'Гість системи') ?></td>
        <td><strong>Статус сумісності:</strong> <?= (int)$build['is_compatible'] === 1 ? 'Повністю сумісна' : 'Виявлено зауваження' ?></td>
    </tr>
    <tr>
        <td><strong>Розрахункове споживання (TDP):</strong> <?= (int)$build['estimated_wattage'] ?> Вт</td>
        <td><strong>Рекомендований БЖ (запас ×1,3):</strong> від <?= $recommendedPsu ?> Вт</td>
    </tr>
</table>

<table class="spec-table">
    <thead>
    <tr>
        <th style="width: 36px;">№</th>
        <th>Категорія</th>
        <th>Артикул</th>
        <th>Найменування комплектуючої</th>
        <th>Ключові параметри</th>
        <th style="width: 55px;">К-сть</th>
        <th>Ціна, грн</th>
        <th>Сума, грн</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($items as $idx => $item): ?>
        <?php
        $specs = [];
        if (!empty($item['socket'])) {
            $specs[] = 'Сокет ' . $item['socket'];
        }
        if (!empty($item['ram_type'])) {
            $specs[] = (string)$item['ram_type'];
        }
        if (!empty($item['form_factor'])) {
            $specs[] = (string)$item['form_factor'];
        }
        if (!empty($item['capacity_gb'])) {
            $specs[] = $item['capacity_gb'] . ' ГБ';
        }
        if (!empty($item['psu_wattage'])) {
            $specs[] = $item['psu_wattage'] . ' Вт';
        } elseif ((int)$item['tdp_watts'] > 0) {
            $specs[] = 'TDP ' . $item['tdp_watts'] . ' Вт';
        }
        $lineSum = ((float)$item['price']) * ((int)$item['quantity']);
        ?>
        <tr>
            <td class="center"><?= $idx + 1 ?></td>
            <td><?= e($item['category_name']) ?></td>
            <td><?= e($item['sku']) ?></td>
            <td><?= e($item['brand'] . ' ' . $item['model']) ?></td>
            <td><?= e(implode(', ', $specs) ?: '—') ?></td>
            <td class="center"><?= (int)$item['quantity'] ?></td>
            <td class="num"><?= number_format((float)$item['price'], 2, ',', ' ') ?></td>
            <td class="num"><?= number_format($lineSum, 2, ',', ' ') ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<div class="summary-box">
    <strong>Загальна вартість конфігурації: <?= number_format((float)$build['total_price'], 2, ',', ' ') ?> грн</strong>
</div>

<div class="signs">
    <div>Конфігурацію сформував: _______________________</div>
    <div>Зі складом ознайомлений: _______________________</div>
</div>
</body>
</html>