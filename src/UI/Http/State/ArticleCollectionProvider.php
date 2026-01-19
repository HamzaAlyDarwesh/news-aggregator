<?php

declare(strict_types=1);

namespace App\UI\Http\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\Pagination;
use ApiPlatform\State\ProviderInterface;
use App\Domain\Article\Repository\ArticleRepositoryInterface;
use App\UI\Http\ApiResource\ArticleResource;

/**
 * @implements ProviderInterface<ArticleResource>
 */
final class ArticleCollectionProvider implements ProviderInterface
{
    public function __construct(
        private readonly ArticleRepositoryInterface $articleRepository,
        private readonly Pagination $pagination
    ) {
    }

    /**
     * @return iterable<ArticleResource>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): iterable
    {
        $page = $this->pagination->getPage($context);
        $limit = $this->pagination->getLimit($operation, $context);

        // Extract filters from request
        $filters = $context['filters'] ?? [];
        $languageCode = isset($filters['language']) && is_string($filters['language'])
            ? $filters['language']
            : null;

        $sortBy = isset($filters['sortBy']) && is_string($filters['sortBy'])
            ? $filters['sortBy']
            : 'publishedAt';

        $sortOrder = isset($filters['sortOrder']) && is_string($filters['sortOrder'])
            ? $filters['sortOrder']
            : 'desc';

        $articles = $this->articleRepository->findAll(
            $page,
            $limit,
            $languageCode,
            $sortBy,
            $sortOrder
        );

        return array_map(
            fn($article) => new ArticleResource(
                $article->id(),
                $article->externalId()->value(),
                $article->title(),
                $article->description(),
                $article->content(),
                $article->source()->name(),
                $article->url(),
                $article->imageUrl(),
                $article->language()->code(),
                $article->publishedAt()->format('c'),
                $article->createdAt()->format('c'),
                $article->updatedAt()->format('c')
            ),
            $articles
        );
    }
}
