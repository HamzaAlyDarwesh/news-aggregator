<?php

declare(strict_types=1);

namespace App\Domain\Article\Repository;

use App\Domain\Article\Entity\Article;
use App\Domain\Article\ValueObject\ExternalArticleId;

interface ArticleRepositoryInterface
{
    public function save(Article $article): void;

    public function findById(string $id): ?Article;

    public function findByExternalId(ExternalArticleId $externalId): ?Article;

    /**
     * @return list<Article>
     */
    public function findAll(int $page = 1, int $limit = 20, ?string $languageCode = null, string $sortBy = 'publishedAt', string $sortOrder = 'desc'): array;

    public function countAll(?string $languageCode = null): int;
}
