<?php

namespace App\Repository;

use App\Entity\LostFoundItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LostFoundItem>
 */
class LostFoundRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LostFoundItem::class);
    }

    /**
     * @return list<LostFoundItem>
     */
    public function findForAdmin(): array
    {
        return $this->createQueryBuilder('item')
            ->orderBy('item.reportedAt', 'DESC')
            ->addOrderBy('item.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<LostFoundItem>
     */
    public function findPublic(?string $kind, ?string $category, string $query): array
    {
        $qb = $this->createQueryBuilder('item')
            ->andWhere('item.status IN (:statuses)')
            ->setParameter('statuses', [LostFoundItem::STATUS_ACTIVE, LostFoundItem::STATUS_PICKUP])
            ->orderBy('item.reportedAt', 'DESC')
            ->addOrderBy('item.id', 'DESC');

        if ('found' === $kind) {
            $qb
                ->andWhere('item.status = :pickup OR item.kind = :found')
                ->setParameter('pickup', LostFoundItem::STATUS_PICKUP)
                ->setParameter('found', 'found');
        } elseif ('lost' === $kind) {
            $qb
                ->andWhere('item.status != :pickup AND item.kind != :found')
                ->setParameter('pickup', LostFoundItem::STATUS_PICKUP)
                ->setParameter('found', 'found');
        }

        if (null !== $category) {
            $qb->andWhere('item.category = :category')->setParameter('category', $category);
        }

        $needle = mb_strtolower(trim($query));
        if ('' !== $needle) {
            $qb
                ->andWhere('LOWER(item.title) LIKE :q OR LOWER(item.name) LIKE :q OR LOWER(item.description) LIKE :q OR LOWER(item.area) LIKE :q OR LOWER(item.category) LIKE :q')
                ->setParameter('q', '%'.$needle.'%');
        }

        return $qb->getQuery()->getResult();
    }
}
