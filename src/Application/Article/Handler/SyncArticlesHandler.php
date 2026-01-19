<?php

declare(strict_types=1);

namespace App\Application\Article\Handler;

use App\Application\Article\Command\SyncArticlesCommand;
use App\Application\Article\DTO\ExternalArticleDTO;
use App\Domain\Article\Entity\Article;
use App\Domain\Article\Repository\ArticleRepositoryInterface;
use App\Domain\Article\ValueObject\ExternalArticleId;
use App\Domain\Article\ValueObject\Language;
use App\Domain\Article\ValueObject\Source;
use App\Infrastructure\External\GNews\GNewsArticleMapper;
use App\Infrastructure\External\GNews\GNewsClientInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Uuid;

final class SyncArticlesHandler
{
    public function __construct(
        private readonly GNewsClientInterface $gNewsClient,
        private readonly GNewsArticleMapper $articleMapper,
        private readonly ArticleRepositoryInterface $articleRepository,
        private readonly LoggerInterface $logger
    ) {
    }

    public function handle(SyncArticlesCommand $command): int
    {
        $totalSynced = 0;
        $totalCreated = 0;
        $totalUpdated = 0;
        $totalSkipped = 0;

        $this->logger->info('Starting article synchronization', [
            'keyword' => $command->keyword,
            'language' => $command->language,
            'pageLimit' => $command->pageLimit,
        ]);

        for ($page = 1; $page <= $command->pageLimit; $page++) {
            try {
                $rawArticles = $this->gNewsClient->search(
                    $command->keyword,
                    $command->language,
                    $command->fromDate,
                    $command->toDate,
                    $page,
                    $command->pageSize
                );

                if (empty($rawArticles)) {
                    $this->logger->info('No more articles found', ['page' => $page]);
                    break;
                }

                foreach ($rawArticles as $rawArticle) {
                    $dto = $this->articleMapper->toDTO($rawArticle);

                    if ($dto === null) {
                        continue;
                    }

                    // Override language from command if specified
                    if ($command->language !== null) {
                        $dto = new ExternalArticleDTO(
                            $dto->externalId,
                            $dto->title,
                            $dto->description,
                            $dto->content,
                            $dto->sourceName,
                            $dto->url,
                            $dto->imageUrl,
                            $command->language,
                            $dto->publishedAt
                        );
                    }

                    $result = $this->syncArticle($dto);

                    match ($result) {
                        'created' => $totalCreated++,
                        'updated' => $totalUpdated++,
                        'skipped' => $totalSkipped++,
                    };

                    $totalSynced++;
                }

                $this->logger->info('Processed page', [
                    'page' => $page,
                    'articles_in_page' => count($rawArticles),
                ]);
            } catch (\Throwable $e) {
                $this->logger->error('Error processing page', [
                    'page' => $page,
                    'error' => $e->getMessage(),
                ]);

                // Continue with next page on error
                continue;
            }
        }

        $this->logger->info('Article synchronization completed', [
            'total_synced' => $totalSynced,
            'created' => $totalCreated,
            'updated' => $totalUpdated,
            'skipped' => $totalSkipped,
        ]);

        return $totalSynced;
    }

    private function syncArticle(ExternalArticleDTO $dto): string
    {
        try {
            $externalId = new ExternalArticleId($dto->externalId);
            $language = new Language($dto->language);
            $source = new Source($dto->sourceName);

            $existingArticle = $this->articleRepository->findByExternalId($externalId);

            if ($existingArticle === null) {
                // Create new article
                $article = Article::create(
                    Uuid::v4()->toRfc4122(),
                    $externalId,
                    $dto->title,
                    $dto->description,
                    $dto->content,
                    $source,
                    $dto->url,
                    $dto->imageUrl,
                    $language,
                    $dto->publishedAt
                );

                $this->articleRepository->save($article);

                $this->logger->debug('Created new article', ['external_id' => $dto->externalId]);

                return 'created';
            }

            // Check if article needs update
            if ($existingArticle->hasChanges(
                $dto->title,
                $dto->description,
                $dto->content,
                $source,
                $dto->url,
                $dto->imageUrl,
                $language,
                $dto->publishedAt
            )) {
                $existingArticle->update(
                    $dto->title,
                    $dto->description,
                    $dto->content,
                    $source,
                    $dto->url,
                    $dto->imageUrl,
                    $language,
                    $dto->publishedAt
                );

                $this->articleRepository->save($existingArticle);

                $this->logger->debug('Updated existing article', ['external_id' => $dto->externalId]);

                return 'updated';
            }

            $this->logger->debug('Article unchanged, skipped', ['external_id' => $dto->externalId]);

            return 'skipped';
        } catch (\Throwable $e) {
            $this->logger->error('Failed to sync article', [
                'external_id' => $dto->externalId,
                'error' => $e->getMessage(),
            ]);

            return 'skipped';
        }
    }
}
