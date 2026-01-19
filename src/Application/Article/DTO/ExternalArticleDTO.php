<?php

declare(strict_types=1);

namespace App\Application\Article\DTO;

use DateTimeImmutable;

final readonly class ExternalArticleDTO
{
    public function __construct(
        public string $externalId,
        public string $title,
        public string $description,
        public string $content,
        public string $sourceName,
        public string $url,
        public ?string $imageUrl,
        public string $language,
        public DateTimeImmutable $publishedAt
    ) {
    }
}
