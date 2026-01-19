<?php

declare(strict_types=1);

namespace App\UI\Http\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Domain\Article\Repository\ArticleRepositoryInterface;
use App\UI\Http\ApiResource\ArticleResource;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProviderInterface<ArticleResource>
 */
final class ArticleItemProvider implements ProviderInterface
{
    public function __construct(
        private readonly ArticleRepositoryInterface $articleRepository
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ArticleResource
    {
        $id = $uriVariables['id'] ?? null;

        if ($id === null || !is_string($id)) {
            throw new NotFoundHttpException('Article not found');
        }

        $article = $this->articleRepository->findById($id);

        if ($article === null) {
            throw new NotFoundHttpException('Article not found');
        }

        return new ArticleResource(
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
        );
    }
}
