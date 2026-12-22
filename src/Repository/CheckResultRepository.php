<?php

namespace App\Repository;

use App\Entity\CheckResult;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CheckResult>
 */
class CheckResultRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CheckResult::class);
    }

    /**
     * @return array<string, CheckResult> results of one device by control id
     */
    public function findByDeviceIndexed(string $device): array
    {
        $results = [];
        foreach ($this->findBy(['device' => $device], ['controlId' => 'ASC']) as $result) {
            $results[$result->getControlId()] = $result;
        }

        return $results;
    }

    public function findOneForControl(string $device, string $controlId): ?CheckResult
    {
        return $this->findOneBy(['device' => $device, 'controlId' => $controlId]);
    }
}
