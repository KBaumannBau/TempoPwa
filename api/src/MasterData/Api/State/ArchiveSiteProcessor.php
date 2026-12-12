<?php

declare(strict_types=1);

namespace App\MasterData\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Api\State\AdminContext;
use App\MasterData\Api\Resource\OfficeSite;
use App\MasterData\Application\Sites\SiteAdministration;

/**
 * @implements ProcessorInterface<null, OfficeSite>
 */
final readonly class ArchiveSiteProcessor implements ProcessorInterface
{
    public function __construct(private SiteAdministration $sites, private AdminContext $admin)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OfficeSite
    {
        return OfficeSite::of($this->sites->archive(SiteProvider::siteId($uriVariables), $this->admin->adminId()));
    }
}
