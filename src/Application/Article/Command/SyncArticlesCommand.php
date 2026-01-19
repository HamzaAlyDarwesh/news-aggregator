<?php

declare(strict_types=1);

namespace App\Application\Article\Command;

final readonly class SyncArticlesCommand
{
    public function __construct(
        public ?string $keyword = null,
        public ?string $language = null,
        public ?string $fromDate = null,
        public ?string $toDate = null,
        public int $pageLimit = 1,
        public int $pageSize = 10
    ) {
    }
}
