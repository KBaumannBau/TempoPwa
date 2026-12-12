<?php

declare(strict_types=1);

namespace App\MasterData\Api\State;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\MasterData\Api\Resource\OfficeSite;
use App\MasterData\Application\Sites\SiteAdministration;
use App\MasterData\Application\Sites\SiteDirectory;

/**
 * @implements ProviderInterface<OfficeSite>
 */
final readonly class SiteProvider implements ProviderInterface
{
    public function __construct(private SiteDirectory $directory, private SiteAdministration $sites)
    {
    }

    /** @return list<OfficeSite>|OfficeSite */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array|OfficeSite
    {
        if ($operation instanceof CollectionOperationInterface) {
            return array_map(OfficeSite::of(...), $this->directory->all($operation->getName() === 'office_sites_archive'));
        }

        return OfficeSite::of($this->sites->find(self::siteId($uriVariables)));
    }

    /** @param array<string, mixed> $uriVariables */
    public static function siteId(array $uriVariables): string
    {
        $id = $uriVariables['id'] ?? '';

        return \is_string($id) ? $id : '';
    }
}
