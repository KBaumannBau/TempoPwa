<?php

declare(strict_types=1);

namespace App\MasterData\Domain;

interface SiteRepository
{
    public function add(Site $site): void;

    public function find(string $id): ?Site;

    public function findByCostCenter(string $costCenter): ?Site;

    /** @return list<Site> ordered by cost center */
    public function all(bool $includeArchived = false): array;
}
