<?php

namespace App\Repository;

use App\Entity\BoardSetting;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BoardSetting>
 */
class BoardSettingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BoardSetting::class);
    }

    public function getValue(string $key): ?string
    {
        $row = $this->find($key);

        return $row?->getValue();
    }
}