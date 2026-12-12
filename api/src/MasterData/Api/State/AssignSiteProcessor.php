<?php

declare(strict_types=1);

namespace App\MasterData\Api\State;

use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Api\State\AdminContext;
use App\MasterData\Api\Resource\OfficeSite;
use App\MasterData\Api\Resource\SiteAssignmentRequest;
use App\MasterData\Application\Sites\SiteAdministration;
use App\MasterData\Domain\SiteRole;

/**
 * @implements ProcessorInterface<SiteAssignmentRequest, OfficeSite>
 */
final readonly class AssignSiteProcessor implements ProcessorInterface
{
    public function __construct(private SiteAdministration $sites, private AdminContext $admin)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OfficeSite
    {
        $role = $operation instanceof HttpOperation && str_ends_with($operation->getUriTemplate() ?? '', '/site-manager') ? SiteRole::SiteManager : SiteRole::SiteForeman;

        return OfficeSite::of($this->sites->assign(SiteProvider::siteId($uriVariables), $role, $data->personId, $this->admin->adminId()));
    }
}
