<?php

declare(strict_types=1);

namespace App\Access\Infrastructure\Doctrine;

use App\Access\Domain\OfficeSession;
use App\Access\Domain\OfficeSessionRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineOfficeSessionRepository implements OfficeSessionRepository
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function find(string $id): ?OfficeSession
    {
        return $this->em->find(OfficeSession::class, $id);
    }

    public function add(OfficeSession $session): void
    {
        $this->em->persist($session);
    }

    public function findOpenForPerson(string $personId): array
    {
        /** @var list<OfficeSession> */
        return $this->em->createQueryBuilder()
            ->select('s')->from(OfficeSession::class, 's')
            ->where('s.personId = :person AND s.endedAt IS NULL')
            ->setParameter('person', $personId)
            ->getQuery()->getResult();
    }
}
