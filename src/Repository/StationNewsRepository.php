<?php

namespace App\Repository;

use App\Entity\StationNews;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<StationNews>
 */
class StationNewsRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, StationNews::class);
  }

  /**
   * @return list<StationNews>
   */
  public function findForHomepage(\DateTimeImmutable $now, int $limit = 8): array
  {
    $items = $this->createQueryBuilder('n')
      ->andWhere('n.isPublished = true')
      ->orderBy('n.isFeatured', 'DESC')
      ->addOrderBy('n.publishedAt', 'DESC')
      ->getQuery()
      ->getResult();

    $visible = array_values(array_filter(
      $items,
      static fn (StationNews $item): bool => $item->visibleOnHomepage($now),
    ));

    return \array_slice($visible, 0, $limit);
  }

  /**
   * @return list<StationNews>
   */
  public function findPublished(\DateTimeImmutable $now): array
  {
    $items = $this->createQueryBuilder('n')
      ->andWhere('n.isPublished = true')
      ->orderBy('n.isFeatured', 'DESC')
      ->addOrderBy('n.publishedAt', 'DESC')
      ->getQuery()
      ->getResult();

    return array_values(array_filter(
      $items,
      static fn (StationNews $item): bool => $item->isPublic($now),
    ));
  }

  public function findPublishedBySlug(string $slug, \DateTimeImmutable $now): ?StationNews
  {
    $item = $this->findOneBy(['slug' => strtolower(trim($slug))]);
    if (!$item instanceof StationNews) {
      return null;
    }

    return $item->isPublic($now) ? $item : null;
  }

  /**
   * @return list<StationNews>
   */
  public function findOtherNews(StationNews $current, \DateTimeImmutable $now, int $limit = 5): array
  {
    $items = $this->createQueryBuilder('n')
      ->andWhere('n.isPublished = true')
      ->andWhere('n.id != :id')
      ->setParameter('id', $current->getId())
      ->orderBy('n.publishedAt', 'DESC')
      ->setMaxResults($limit + 5)
      ->getQuery()
      ->getResult();

    return \array_slice($items, 0, $limit);
  }

  /**
   * Published stories whose title, teaser, or body matches the query.
   *
   * @return list<StationNews>
   */
  public function searchPublished(string $query, \DateTimeImmutable $now, int $limit = 24): array
  {
    $term = mb_strtolower(trim($query));
    if ('' === $term) {
      return [];
    }

    $like = '%'.addcslashes($term, '%_\\').'%';

    return $this->createQueryBuilder('n')
      ->andWhere('n.isPublished = true')
      ->andWhere('LOWER(n.title) LIKE :q OR LOWER(n.teaser) LIKE :q OR LOWER(n.body) LIKE :q')
      ->setParameter('q', $like)
      ->orderBy('n.publishedAt', 'DESC')
      ->setMaxResults($limit)
      ->getQuery()
      ->getResult();
  }

  /**
   * @return list<StationNews>
   */
  public function findForAdmin(): array
  {
    return $this->findBy([], ['publishedAt' => 'DESC', 'id' => 'DESC']);
  }
}