<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Compatibility\CompatibilityChecker;
use App\Repositories\BuildRepository;
use App\Repositories\ComponentRepository;
use InvalidArgumentException;

final class BuildController
{
    public function __construct(
        private ComponentRepository $components,
        private BuildRepository $builds,
        private CompatibilityChecker $checker
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function index(): array
    {
        return $this->builds->getAll();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function check(array $payload): array
    {
        $rawItems = $payload['items'] ?? [];
        if (!is_array($rawItems)) {
            throw new InvalidArgumentException('Поле items має бути масивом.');
        }

        $resolved = $this->resolveComponents($rawItems);
        $evaluation = $this->checker->evaluate($resolved);
        $evaluation['components'] = $resolved;

        return $evaluation;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function store(array $payload): array
    {
        $title = trim((string)($payload['title'] ?? ''));
        if ($title === '') {
            throw new InvalidArgumentException('Вкажіть назву конфігурації.');
        }

        $rawItems = $payload['items'] ?? [];
        if (!is_array($rawItems) || $rawItems === []) {
            throw new InvalidArgumentException('Додайте хоча б одну комплектуючу до збірки.');
        }

        $resolved = $this->resolveComponents($rawItems);
        $evaluation = $this->checker->evaluate($resolved);

        $normalizedItems = [];
        foreach ($resolved as $comp) {
            $normalizedItems[] = [
                'component_id' => (int)$comp['id'],
                'quantity' => (int)$comp['quantity'],
            ];
        }

        $buildId = $this->builds->create($title, $normalizedItems, $evaluation);

        return [
            'id' => $buildId,
            'title' => $title,
            'evaluation' => $evaluation,
        ];
    }

    /**
     * @param array<mixed> $rawItems
     * @return list<array<string, mixed>>
     */
    private function resolveComponents(array $rawItems): array
    {
        $quantities = [];
        foreach ($rawItems as $row) {
            if (!is_array($row) || empty($row['component_id'])) {
                continue;
            }
            $id = (int)$row['component_id'];
            $quantities[$id] = ($quantities[$id] ?? 0) + max(1, (int)($row['quantity'] ?? 1));
        }

        $records = $this->components->findByIds(array_keys($quantities));
        foreach ($records as &$record) {
            $record['quantity'] = $quantities[(int)$record['id']] ?? 1;
        }

        return $records;
    }
}