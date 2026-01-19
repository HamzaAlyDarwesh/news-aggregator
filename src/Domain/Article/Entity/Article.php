<?php

declare(strict_types=1);

namespace App\Domain\Article\Entity;

use App\Domain\Article\ValueObject\ExternalArticleId;
use App\Domain\Article\ValueObject\Language;
use App\Domain\Article\ValueObject\Source;
use DateTimeImmutable;

final class Article
{
    private string $id;
    private ExternalArticleId $externalId;
    private string $title;
    private string $description;
    private string $content;
    private Source $source;
    private string $url;
    private ?string $imageUrl;
    private Language $language;
    private DateTimeImmutable $publishedAt;
    private DateTimeImmutable $createdAt;
    private DateTimeImmutable $updatedAt;

    private function __construct(
        string $id,
        ExternalArticleId $externalId,
        string $title,
        string $description,
        string $content,
        Source $source,
        string $url,
        ?string $imageUrl,
        Language $language,
        DateTimeImmutable $publishedAt,
        DateTimeImmutable $createdAt,
        DateTimeImmutable $updatedAt
    ) {
        $this->id = $id;
        $this->externalId = $externalId;
        $this->title = $title;
        $this->description = $description;
        $this->content = $content;
        $this->source = $source;
        $this->url = $url;
        $this->imageUrl = $imageUrl;
        $this->language = $language;
        $this->publishedAt = $publishedAt;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public static function create(
        string $id,
        ExternalArticleId $externalId,
        string $title,
        string $description,
        string $content,
        Source $source,
        string $url,
        ?string $imageUrl,
        Language $language,
        DateTimeImmutable $publishedAt
    ): self {
        $now = new DateTimeImmutable();

        return new self(
            $id,
            $externalId,
            $title,
            $description,
            $content,
            $source,
            $url,
            $imageUrl,
            $language,
            $publishedAt,
            $now,
            $now
        );
    }

    public static function reconstitute(
        string $id,
        ExternalArticleId $externalId,
        string $title,
        string $description,
        string $content,
        Source $source,
        string $url,
        ?string $imageUrl,
        Language $language,
        DateTimeImmutable $publishedAt,
        DateTimeImmutable $createdAt,
        DateTimeImmutable $updatedAt
    ): self {
        return new self(
            $id,
            $externalId,
            $title,
            $description,
            $content,
            $source,
            $url,
            $imageUrl,
            $language,
            $publishedAt,
            $createdAt,
            $updatedAt
        );
    }

    public function update(
        string $title,
        string $description,
        string $content,
        Source $source,
        string $url,
        ?string $imageUrl,
        Language $language,
        DateTimeImmutable $publishedAt
    ): void {
        $this->title = $title;
        $this->description = $description;
        $this->content = $content;
        $this->source = $source;
        $this->url = $url;
        $this->imageUrl = $imageUrl;
        $this->language = $language;
        $this->publishedAt = $publishedAt;
        $this->updatedAt = new DateTimeImmutable();
    }

    public function hasChanges(
        string $title,
        string $description,
        string $content,
        Source $source,
        string $url,
        ?string $imageUrl,
        Language $language,
        DateTimeImmutable $publishedAt
    ): bool {
        return $this->title !== $title
            || $this->description !== $description
            || $this->content !== $content
            || !$this->source->equals($source)
            || $this->url !== $url
            || $this->imageUrl !== $imageUrl
            || !$this->language->equals($language)
            || $this->publishedAt != $publishedAt;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function externalId(): ExternalArticleId
    {
        return $this->externalId;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function content(): string
    {
        return $this->content;
    }

    public function source(): Source
    {
        return $this->source;
    }

    public function url(): string
    {
        return $this->url;
    }

    public function imageUrl(): ?string
    {
        return $this->imageUrl;
    }

    public function language(): Language
    {
        return $this->language;
    }

    public function publishedAt(): DateTimeImmutable
    {
        return $this->publishedAt;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
