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
            ->andWhere('item.published = true')
            ->andWhere('item.status = :status')
            ->setParameter('status', LostFoundItem::STATUS_ACTIVE)
            ->orderBy('item.reportedAt', 'DESC')
            ->addOrderBy('item.id', 'DESC');

        if (null !== $kind) {
            $qb->andWhere('item.kind = :kind')->setParameter('kind', $kind);
        }

        if (null !== $category) {
            $qb->andWhere('item.category = :category')->setParameter('category', $category);
        }

        $needle = mb_strtolower(trim($query));
        if ('' !== $needle) {
            $qb
                ->andWhere('LOWER(item.titleEn) LIKE :q OR LOWER(item.titleLocal) LIKE :q OR LOWER(item.descriptionEn) LIKE :q OR LOWER(item.descriptionLocal) LIKE :q OR LOWER(item.areaEn) LIKE :q OR LOWER(item.areaLocal) LIKE :q OR LOWER(item.category) LIKE :q')
                ->setParameter('q', '%'.$needle.'%');
        }

        return $qb->getQuery()->getResult();
    }
}
