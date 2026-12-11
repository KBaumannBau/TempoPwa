<?php

declare(strict_types=1);

namespace App\MasterData\Infrastructure\Doctrine;

use App\MasterData\Domain\SiteAssignment;
use App\MasterData\Domain\SiteAssignmentRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineSiteAssignmentRepository implements SiteAssignmentRepository
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function add(SiteAssignment $assignment): void
    {
        $this->em->persist($assignment);
    }

    public function onSite(string $siteId, \DateTimeImmutable $day): array
    {
        return $this->validOn('a.siteId = :id', $siteId, $day);
    }

    public function ofPerson(string $personId, \DateTimeImmutable $day): array
    {
        return $this->validOn('a.personId = :id', $personId, $day);
    }

    /** @return list<SiteAssignment> */
    private function validOn(string $condition, string $id, \DateTimeImmutable $day): array
    {
        /** @var list<SiteAssignment> */
        return $this->em->createQueryBuilder()
            ->select('a')
            ->from(SiteAssignment::class, 'a')
            ->where($condition)
            ->andWhere('a.validFrom <= :day')
            ->andWhere('a.validTo IS NULL OR a.validTo >= :day')
            ->orderBy('a.role')
            ->setParameter('id', $id)
            ->setParameter('day', $day->setTime(0, 0), 'date_immutable')
            ->getQuery()
            ->getResult();
    }
}
