<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Mapper;

use App\Domain\Article\Entity\Article;
use App\Domain\Article\ValueObject\ExternalArticleId;
use App\Domain\Article\ValueObject\Language;
use App\Domain\Article\ValueObject\Source;
use App\Infrastructure\Persistence\Doctrine\Entity\ArticleEntity;

final class ArticleMapper
{
    public function toDomain(ArticleEntity $entity): Article
    {
        return Article::reconstitute(
            $entity->getId(),
            new ExternalArticleId($entity->getExternalId()),
            $entity->getTitle(),
            $entity->getDescription(),
            $entity->getContent(),
            new Source($entity->getSourceName()),
            $entity->getUrl(),
            $entity->getImageUrl(),
            new Language($entity->getLanguage()),
            $entity->getPublishedAt(),
            $entity->getCreatedAt(),
            $entity->getUpdatedAt()
        );
    }

    public function toEntity(Article $article): ArticleEntity
    {
        return new ArticleEntity(
            $article->id(),
            $article->externalId()->value(),
            $article->title(),
            $article->description(),
            $article->content(),
            $article->source()->name(),
            $article->url(),
            $article->imageUrl(),
            $article->language()->code(),
            $article->publishedAt(),
            $article->createdAt(),
            $article->updatedAt()
        );
    }

    public function updateEntity(Article $article, ArticleEntity $entity): void
    {
        $entity->setTitle($article->title());
        $entity->setDescription($article->description());
        $entity->setContent($article->content());
        $entity->setSourceName($article->source()->name());
        $entity->setUrl($article->url());
        $entity->setImageUrl($article->imageUrl());
        $entity->setLanguage($article->language()->code());
        $entity->setPublishedAt($article->publishedAt());
        $entity->setUpdatedAt($article->updatedAt());
    }
}
