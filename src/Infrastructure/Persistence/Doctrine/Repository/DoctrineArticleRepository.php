<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Article\Entity\Article;
use App\Domain\Article\Repository\ArticleRepositoryInterface;
use App\Domain\Article\ValueObject\ExternalArticleId;
use App\Infrastructure\Persistence\Doctrine\Entity\ArticleEntity;
use App\Infrastructure\Persistence\Doctrine\Mapper\ArticleMapper;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;

final class DoctrineArticleRepository implements ArticleRepositoryInterface
{
    /** @var EntityRepository<ArticleEntity> */
    private EntityRepository $repository;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ArticleMapper $mapper
    ) {
        /** @var EntityRepository<ArticleEntity> $repository */
        $repository = $this->entityManager->getRepository(ArticleEntity::class);
        $this->repository = $repository;
    }

    public function save(Article $article): void
    {
        $existingEntity = $this->repository->findOneBy(['externalId' => $article->externalId()->value()]);

        if ($existingEntity instanceof ArticleEntity) {
            $this->mapper->updateEntity($article, $existingEntity);
        } else {
            $entity = $this->mapper->toEntity($article);
            $this->entityManager->persist($entity);
        }

        $this->entityManager->flush();
    }

    public function findById(string $id): ?Article
    {
        $entity = $this->repository->find($id);

        if (!$entity instanceof ArticleEntity) {
            return null;
        }

        return $this->mapper->toDomain($entity);
    }

    public function findByExternalId(ExternalArticleId $externalId): ?Article
    {
        $entity = $this->repository->findOneBy(['externalId' => $externalId->value()]);

        if (!$entity instanceof ArticleEntity) {
            return null;
        }

        return $this->mapper->toDomain($entity);
    }

    public function findAll(
        int $page = 1,
        int $limit = 20,
        ?string $languageCode = null,
        string $sortBy = 'publishedAt',
        string $sortOrder = 'desc'
    ): array {
        $qb = $this->repository->createQueryBuilder('a');

        if ($languageCode !== null) {
            $qb->where('a.language = :language')
                ->setParameter('language', $languageCode);
        }

        $qb->orderBy('a.' . $sortBy, strtoupper($sortOrder))
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        $entities = $qb->getQuery()->getResult();

        return array_values(array_map(
            fn(ArticleEntity $entity): Article => $this->mapper->toDomain($entity),
            $entities
        ));
    }

    public function countAll(?string $languageCode = null): int
    {
        $qb = $this->repository->createQueryBuilder('a')
            ->select('COUNT(a.id)');

        if ($languageCode !== null) {
            $qb->where('a.language = :language')
                ->setParameter('language', $languageCode);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}
