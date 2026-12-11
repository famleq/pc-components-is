<?php
declare(strict_types=1);

namespace App\Compatibility;

final class CompatibilityChecker
{
    private const float PSU_SAFETY_FACTOR = 1.3;

    /** @var array<string, list<string>> */
    private const array CASE_FORM_FACTOR_SUPPORT = [
        'ATX' => ['ATX', 'Micro-ATX', 'Mini-ITX'],
        'Micro-ATX' => ['Micro-ATX', 'Mini-ITX'],
        'Mini-ITX' => ['Mini-ITX'],
    ];

    /**
     * @param list<array<string, mixed>> $items
     * @return array<string, mixed>
     */
    public function evaluate(array $items): array
    {
        $errors = [];
        $warnings = [];
        $byCategory = [];
        $totalPrice = 0.0;
        $estimatedWattage = 0;

        foreach ($items as $item) {
            $qty = max(1, (int)($item['quantity'] ?? 1));
            $slug = (string)($item['category_slug'] ?? '');
            $byCategory[$slug][] = $item;

            $totalPrice += ((float)$item['price']) * $qty;
            $estimatedWattage += ((int)$item['tdp_watts']) * $qty;
        }

        $cpu = $byCategory['cpu'][0] ?? null;
        $mb = $byCategory['motherboard'][0] ?? null;
        $rams = $byCategory['ram'] ?? [];
        $gpus = $byCategory['gpu'] ?? [];
        $psu = $byCategory['psu'][0] ?? null;
        $case = $byCategory['case'][0] ?? null;
        $cooler = $byCategory['cooler'][0] ?? null;

        // 1. Сумісність сокета процесора і материнської плати
        if ($cpu !== null && $mb !== null && $cpu['socket'] !== $mb['socket']) {
            $errors[] = sprintf(
                'Несумісний сокет: процесор %s (%s) не підходить до материнської плати %s (%s).',
                $cpu['model'],
                $cpu['socket'],
                $mb['model'],
                $mb['socket']
            );
        }

        // 2. Сумісність покоління оперативної пам'яті (DDR4 / DDR5)
        foreach ($rams as $ram) {
            if ($cpu !== null && $cpu['ram_type'] !== null && $ram['ram_type'] !== $cpu['ram_type']) {
                $errors[] = sprintf(
                    'Несумісна ОЗП: процесор %s підтримує %s, а обрано %s (%s).',
                    $cpu['model'],
                    $cpu['ram_type'],
                    $ram['model'],
                    $ram['ram_type']
                );
            }
            if ($mb !== null && $mb['ram_type'] !== null && $ram['ram_type'] !== $mb['ram_type']) {
                $errors[] = sprintf(
                    'Несумісна ОЗП: материнська плата %s працює з %s, а обрано %s (%s).',
                    $mb['model'],
                    $mb['ram_type'],
                    $ram['model'],
                    $ram['ram_type']
                );
            }
        }

        // 3. Сумісність форм-фактора материнської плати та корпусу
        if ($mb !== null && $case !== null) {
            $caseFf = (string)$case['form_factor'];
            $mbFf = (string)$mb['form_factor'];
            $supported = self::CASE_FORM_FACTOR_SUPPORT[$caseFf] ?? [$caseFf];

            if (!in_array($mbFf, $supported, true)) {
                $errors[] = sprintf(
                    'Плата %s (%s) не поміститься в корпус %s (підтримує лише %s).',
                    $mb['model'],
                    $mbFf,
                    $case['model'],
                    implode(', ', $supported)
                );
            }
        }

        // 4. Перевірка фізичних габаритів (довжина GPU та висота кулера)
        if ($case !== null) {
            $maxGpuLength = (int)($case['length_mm'] ?? 0);
            foreach ($gpus as $gpu) {
                $gpuLength = (int)($gpu['length_mm'] ?? 0);
                if ($maxGpuLength > 0 && $gpuLength > $maxGpuLength) {
                    $errors[] = sprintf(
                        'Відеокарта %s (%d мм) перевищує ліміт корпусу %s (%d мм).',
                        $gpu['model'],
                        $gpuLength,
                        $case['model'],
                        $maxGpuLength
                    );
                }
            }

            $maxCoolerHeight = (int)($case['height_mm'] ?? 0);
            $coolerHeight = (int)($cooler['height_mm'] ?? 0);
            if ($cooler !== null && $maxCoolerHeight > 0 && $coolerHeight > $maxCoolerHeight) {
                $errors[] = sprintf(
                    'Кулер %s (%d мм) занадто високий для корпусу %s (максимум %d мм).',
                    $cooler['model'],
                    $coolerHeight,
                    $case['model'],
                    $maxCoolerHeight
                );
            }
        }

        // 5. Сумісність кріплення кулера з сокетом
        $targetSocket = $cpu['socket'] ?? $mb['socket'] ?? null;
        if ($cooler !== null && $targetSocket !== null && !empty($cooler['socket'])) {
            $supportedSockets = array_map('trim', explode(',', (string)$cooler['socket']));
            if (!in_array((string)$targetSocket, $supportedSockets, true)) {
                $errors[] = sprintf(
                    'Кулер %s (сокети: %s) не має кріплення під сокет %s.',
                    $cooler['model'],
                    $cooler['socket'],
                    $targetSocket
                );
            }
        }

        // 6. Розрахунок енергоспоживання та перевірка потужності БЖ
        $recommendedPsu = (int)ceil($estimatedWattage * self::PSU_SAFETY_FACTOR);
        $selectedPsuWattage = $psu !== null ? (int)$psu['psu_wattage'] : null;

        if ($selectedPsuWattage !== null && $selectedPsuWattage < $recommendedPsu) {
            $errors[] = sprintf(
                'Недостатня потужність БЖ: %s видає %d Вт, рекомендовано від %d Вт (розрахункове навантаження %d Вт × 1.3).',
                $psu['model'],
                $selectedPsuWattage,
                $recommendedPsu,
                $estimatedWattage
            );
        }

        // 7. Перевірка комплектності обов'язкових вузлів (попередження)
        $required = [
            'cpu' => 'процесор',
            'motherboard' => 'материнську плату',
            'ram' => 'оперативну памʼять',
            'storage' => 'накопичувач SSD',
            'psu' => 'блок живлення',
            'case' => 'корпус',
        ];
        foreach ($required as $slug => $label) {
            if (empty($byCategory[$slug])) {
                $warnings[] = "Не обрано {$label}.";
            }
        }

        return [
            'is_compatible' => count($errors) === 0,
            'errors' => $errors,
            'warnings' => $warnings,
            'total_price' => round($totalPrice, 2),
            'estimated_wattage' => $estimatedWattage,
            'recommended_psu_wattage' => $recommendedPsu,
            'selected_psu_wattage' => $selectedPsuWattage,
        ];
    }
}