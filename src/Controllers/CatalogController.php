<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ComponentRepository;

final class CatalogController
{
    public function __construct(private ComponentRepository $components)
    {
    }

    /** @return list<array<string, mixed>> */
    public function categories(): array
    {
        return $this->components->getCategories();
    }

    /**
     * @param array<string, mixed> $query
     * @return list<array<string, mixed>>
     */
    public function list(array $query): array
    {
        return $this->components->findAll($query);
    }
}