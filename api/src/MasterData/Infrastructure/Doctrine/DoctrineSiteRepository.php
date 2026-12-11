<?php

declare(strict_types=1);

namespace App\MasterData\Infrastructure\Doctrine;

use App\MasterData\Domain\Site;
use App\MasterData\Domain\SiteRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineSiteRepository implements SiteRepository
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function add(Site $site): void
    {
        $this->em->persist($site);
    }

    public function find(string $id): ?Site
    {
        return $this->em->find(Site::class, $id);
    }

    public function findByCostCenter(string $costCenter): ?Site
    {
        return $this->em->getRepository(Site::class)->findOneBy(['costCenter' => $costCenter]);
    }

    public function all(bool $includeArchived = false): array
    {
        $query = $this->em->createQueryBuilder()->select('s')->from(Site::class, 's')->orderBy('s.costCenter');
        if (!$includeArchived) {
            $query->where('s.archivedAt IS NULL');
        }

        /** @var list<Site> */
        return $query->getQuery()->getResult();
    }
}
