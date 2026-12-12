<?php

declare(strict_types=1);

namespace App\MasterData\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Api\State\AdminContext;
use App\MasterData\Api\Resource\NewSiteRequest;
use App\MasterData\Api\Resource\OfficeSite;
use App\MasterData\Application\Sites\NewSite;
use App\MasterData\Application\Sites\SiteAdministration;

/**
 * @implements ProcessorInterface<NewSiteRequest, OfficeSite>
 */
final readonly class CreateSiteProcessor implements ProcessorInterface
{
    public function __construct(private SiteAdministration $sites, private AdminContext $admin)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OfficeSite
    {
        $description = $data->description !== null && trim($data->description) !== '' ? trim($data->description) : null;

        return OfficeSite::of($this->sites->create(new NewSite(
            $data->costCenter, trim($data->street), $data->postalCode, trim($data->city), $description, $data->locationCheck, $data->siteManagerId, $data->siteForemanId,
        ), $this->admin->adminId()));
    }
}
