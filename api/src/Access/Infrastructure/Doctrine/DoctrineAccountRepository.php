<?php

declare(strict_types=1);

namespace App\Access\Infrastructure\Doctrine;

use App\Access\Domain\Account;
use App\Access\Domain\AccountRepository;
use App\Access\Domain\Username;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineAccountRepository implements AccountRepository
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function findByUsername(Username $username): ?Account
    {
        return $this->em->getRepository(Account::class)->findOneBy(['username' => $username->value]);
    }

    public function findByEmail(string $email): ?Account
    {
        /** @var Account|null */
        return $this->em->createQueryBuilder()
            ->select('a')->from(Account::class, 'a')
            ->where('LOWER(a.email) = LOWER(:email)')
            ->setParameter('email', trim($email))
            ->getQuery()->getOneOrNullResult();
    }

    public function findByPersonId(string $personId): ?Account
    {
        return $this->em->find(Account::class, $personId);
    }

    public function add(Account $account): void
    {
        $this->em->persist($account);
    }
}
