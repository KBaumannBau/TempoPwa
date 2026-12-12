<?php

declare(strict_types=1);

namespace App\MasterData\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\MasterData\Api\Resource\SitePeople;
use App\MasterData\Api\Resource\SitePersonView;
use App\MasterData\Application\Sites\SitePerson;
use App\MasterData\Application\Sites\SiteDirectory;

/**
 * @implements ProviderInterface<SitePeople>
 */
final readonly class SitePeopleProvider implements ProviderInterface
{
    public function __construct(private SiteDirectory $directory)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): SitePeople
    {
        $view = static fn (SitePerson $p): SitePersonView => new SitePersonView($p->personId, $p->firstName, $p->lastName, $p->role);
        $foremen = $this->directory->withRole('site_foreman', 'foreman');
        usort($foremen, static fn (SitePerson $a, SitePerson $b): int => [$a->role !== 'site_foreman', $a->lastName, $a->firstName] <=> [$b->role !== 'site_foreman', $b->lastName, $b->firstName]);

        return new SitePeople(array_map($view, $this->directory->withRole('site_manager')), array_map($view, $foremen));
    }
}
