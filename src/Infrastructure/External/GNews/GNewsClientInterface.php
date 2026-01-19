<?php

declare(strict_types=1);

namespace App\Infrastructure\External\GNews;

interface GNewsClientInterface
{
    /**
     * @return list<array<string, mixed>>
     */
    public function search(
        ?string $keyword = null,
        ?string $language = null,
        ?string $fromDate = null,
        ?string $toDate = null,
        int $page = 1,
        int $max = 10
    ): array;
}
