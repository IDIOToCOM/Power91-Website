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

  /**
   * @return array{leads: list<StationNews>, sidebar: list<StationNews>}
   */
  public function findNewsPage(\DateTimeImmutable $now): array
  {
    $pinned = [];
    $unpinned = [];
    foreach ($this->findPublished($now) as $story) {
      if ($story->isFeatured()) {
        $pinned[] = $story;
      } else {
        $unpinned[] = $story;
      }
    }

    usort($pinned, static function (StationNews $left, StationNews $right): int {
      $leftTime = $left->getPinnedAt()?->getTimestamp() ?? 0;
      $rightTime = $right->getPinnedAt()?->getTimestamp() ?? 0;

      return $rightTime <=> $leftTime ?: ($right->getId() ?? 0) <=> ($left->getId() ?? 0);
    });
    usort($unpinned, static function (StationNews $left, StationNews $right): int {
      return $right->getPublishedAt() <=> $left->getPublishedAt() ?: ($right->getId() ?? 0) <=> ($left->getId() ?? 0);
    });

    if ([] !== $pinned) {
      return [
        'leads' => $pinned,
        'sidebar' => $unpinned,
      ];
    }

    return [
      'leads' => [] === $unpinned ? [] : [$unpinned[0]],
      'sidebar' => \array_slice($unpinned, 1),
    ];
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
      ->orderBy('n.isFeatured', 'DESC')
      ->addOrderBy('n.publishedAt', 'DESC')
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
      ->orderBy('n.isFeatured', 'DESC')
      ->addOrderBy('n.pinnedAt', 'DESC')
      ->addOrderBy('n.publishedAt', 'DESC')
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