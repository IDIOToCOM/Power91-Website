<?php

namespace App\Repository;

use App\Entity\ContactInquiry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ContactInquiry>
 */
class ContactInquiryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactInquiry::class);
    }

    /**
     * @return list<ContactInquiry>
     */
    public function findLatest(int $limit = 5): array
    {
        return $this->createQueryBuilder('inquiry')
            ->orderBy('inquiry.createdAt', 'DESC')
            ->addOrderBy('inquiry.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<ContactInquiry>
     */
    public function findAllNewestFirst(): array
    {
        return $this->createQueryBuilder('inquiry')
            ->orderBy('inquiry.createdAt', 'DESC')
            ->addOrderBy('inquiry.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function hasRecentDuplicate(string $email, string $message, \DateTimeImmutable $since): bool
    {
        $count = $this->createQueryBuilder('inquiry')
            ->select('COUNT(inquiry.id)')
            ->andWhere('LOWER(inquiry.email) = :email')
            ->andWhere('inquiry.message = :message')
            ->andWhere('inquiry.createdAt >= :since')
            ->setParameter('email', strtolower($email))
            ->setParameter('message', $message)
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $count > 0;
    }
}
