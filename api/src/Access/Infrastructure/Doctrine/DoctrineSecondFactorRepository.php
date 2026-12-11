<?php

declare(strict_types=1);

namespace App\Access\Infrastructure\Doctrine;

use App\Access\Domain\SecondFactor;
use App\Access\Domain\SecondFactorRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineSecondFactorRepository implements SecondFactorRepository
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function add(SecondFactor $factor): void
    {
        $this->em->persist($factor);
    }

    public function findConfirmedTotp(string $personId): ?SecondFactor
    {
        /** @var SecondFactor|null */
        return $this->em->createQueryBuilder()
            ->select('f')->from(SecondFactor::class, 'f')
            ->where('f.personId = :person AND f.kind = :kind AND f.confirmedAt IS NOT NULL AND f.removedAt IS NULL')
            ->setParameter('person', $personId)->setParameter('kind', SecondFactor::KIND_TOTP)
            ->getQuery()->getOneOrNullResult();
    }

    public function findUnconfirmed(string $personId): array
    {
        /** @var list<SecondFactor> */
        return $this->em->createQueryBuilder()
            ->select('f')->from(SecondFactor::class, 'f')
            ->where('f.personId = :person AND f.confirmedAt IS NULL AND f.removedAt IS NULL')
            ->orderBy('f.createdAt', 'DESC')
            ->setParameter('person', $personId)
            ->getQuery()->getResult();
    }
}
