<?php

declare(strict_types=1);

namespace App\MasterData\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\MasterData\Api\Resource\OfficeSite;
use App\MasterData\Application\Sites\SiteAdministration;

/**
 * @implements ProcessorInterface<null, OfficeSite>
 */
final readonly class RestoreSiteProcessor implements ProcessorInterface
{
    public function __construct(private SiteAdministration $sites)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OfficeSite
    {
        return OfficeSite::of($this->sites->restore(SiteProvider::siteId($uriVariables)));
    }
}
