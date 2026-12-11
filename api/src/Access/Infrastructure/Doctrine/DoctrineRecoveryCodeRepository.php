<?php

declare(strict_types=1);

namespace App\Access\Infrastructure\Doctrine;

use App\Access\Domain\RecoveryCode;
use App\Access\Domain\RecoveryCodeRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineRecoveryCodeRepository implements RecoveryCodeRepository
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function add(RecoveryCode $code): void
    {
        $this->em->persist($code);
    }

    public function findOpen(string $personId): array
    {
        /** @var list<RecoveryCode> */
        return $this->em->createQueryBuilder()
            ->select('c')->from(RecoveryCode::class, 'c')
            ->where('c.personId = :person AND c.usedAt IS NULL AND c.revokedAt IS NULL')
            ->setParameter('person', $personId)
            ->getQuery()->getResult();
    }
}
