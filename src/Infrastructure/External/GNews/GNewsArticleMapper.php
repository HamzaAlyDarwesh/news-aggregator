<?php

declare(strict_types=1);

namespace App\Infrastructure\External\GNews;

use App\Application\Article\DTO\ExternalArticleDTO;
use DateTimeImmutable;
use Psr\Log\LoggerInterface;

final class GNewsArticleMapper
{
    public function __construct(
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param array<string, mixed> $rawArticle
     */
    public function toDTO(array $rawArticle): ?ExternalArticleDTO
    {
        try {
            // Extract required fields with validation
            $title = $this->extractString($rawArticle, 'title');
            $description = $this->extractString($rawArticle, 'description');
            $content = $this->extractString($rawArticle, 'content');
            $url = $this->extractString($rawArticle, 'url');
            $publishedAt = $this->extractDate($rawArticle, 'publishedAt');

            // Extract source
            $source = $rawArticle['source'] ?? [];
            $sourceName = is_array($source) && isset($source['name'])
                ? (string) $source['name']
                : 'Unknown';

            // Extract optional image
            $imageUrl = isset($rawArticle['image']) && is_string($rawArticle['image'])
                ? $rawArticle['image']
                : null;

            // Use URL as external ID (GNews doesn't provide a dedicated ID)
            $externalId = $url;

            // Language is not in response, will be set from request parameter
            $language = 'en'; // Default, will be overridden

            return new ExternalArticleDTO(
                $externalId,
                $title,
                $description,
                $content,
                $sourceName,
                $url,
                $imageUrl,
                $language,
                $publishedAt
            );
        } catch (\Throwable $e) {
            $this->logger->warning('Failed to map GNews article', [
                'error' => $e->getMessage(),
                'article' => $rawArticle,
            ]);

            return null;
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function extractString(array $data, string $key): string
    {
        if (!isset($data[$key])) {
            throw new \InvalidArgumentException("Missing required field: {$key}");
        }

        $value = (string) $data[$key];

        if (trim($value) === '') {
            throw new \InvalidArgumentException("Empty value for required field: {$key}");
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function extractDate(array $data, string $key): DateTimeImmutable
    {
        if (!isset($data[$key])) {
            throw new \InvalidArgumentException("Missing required date field: {$key}");
        }

        $value = (string) $data[$key];

        try {
            return new DateTimeImmutable($value);
        } catch (\Exception $e) {
            throw new \InvalidArgumentException(
                "Invalid date format for field {$key}: {$value}",
                0,
                $e
            );
        }
    }
}
