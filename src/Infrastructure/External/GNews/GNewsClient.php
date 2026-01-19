<?php

declare(strict_types=1);

namespace App\Infrastructure\External\GNews;

use App\Infrastructure\External\GNews\Exception\GNewsApiException;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class GNewsClient implements GNewsClientInterface
{
    private const BASE_URL = 'https://gnews.io/api/v4';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        private readonly string $apiKey
    ) {
    }

    public function search(
        ?string $keyword = null,
        ?string $language = null,
        ?string $fromDate = null,
        ?string $toDate = null,
        int $page = 1,
        int $max = 10
    ): array {
        $query = [
            'apikey' => $this->apiKey,
            'max' => min($max, 100), // GNews max is 100
            'page' => $page,
        ];

        if ($keyword !== null && $keyword !== '') {
            $query['q'] = $keyword;
        }

        if ($language !== null && $language !== '') {
            $query['lang'] = $language;
        }

        if ($fromDate !== null) {
            $query['from'] = $fromDate;
        }

        if ($toDate !== null) {
            $query['to'] = $toDate;
        }

        $endpoint = self::BASE_URL . '/search';

        try {
            $response = $this->httpClient->request('GET', $endpoint, [
                'query' => $query,
                'timeout' => 30,
            ]);

            $statusCode = $response->getStatusCode();

            if ($statusCode === 429) {
                throw new GNewsApiException('GNews API rate limit exceeded (429). Please try again later.');
            }

            if ($statusCode >= 400) {
                $this->logger->error('GNews API error', [
                    'status_code' => $statusCode,
                    'response' => $response->getContent(false),
                ]);

                throw new GNewsApiException(
                    sprintf('GNews API returned error status code: %d', $statusCode)
                );
            }

            $data = $response->toArray();

            if (!isset($data['articles']) || !is_array($data['articles'])) {
                $this->logger->warning('GNews API response missing articles array', ['data' => $data]);
                return [];
            }

            return array_values($data['articles']);
        } catch (GNewsApiException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->logger->error('GNews API communication error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw new GNewsApiException(
                'Failed to communicate with GNews API: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }
}
