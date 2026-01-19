<?php

declare(strict_types=1);

namespace App\UI\Http\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\UI\Http\State\ArticleCollectionProvider;
use App\UI\Http\State\ArticleItemProvider;

#[ApiResource(
    shortName: 'Article',
    operations: [
        new Get(
            uriTemplate: '/articles/{id}',
            provider: ArticleItemProvider::class
        ),
        new GetCollection(
            uriTemplate: '/articles',
            provider: ArticleCollectionProvider::class
        ),
    ],
    paginationEnabled: true,
    paginationItemsPerPage: 20,
    paginationMaximumItemsPerPage: 100
)]
final class ArticleResource
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public readonly string $id,
        public readonly string $externalId,
        public readonly string $title,
        public readonly string $description,
        public readonly string $content,
        public readonly string $sourceName,
        public readonly string $url,
        public readonly ?string $imageUrl,
        public readonly string $language,
        public readonly string $publishedAt,
        public readonly string $createdAt,
        public readonly string $updatedAt
    ) {
    }
}
