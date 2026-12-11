<?php

declare(strict_types=1);

namespace App\Staff\Api\State;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Staff\Api\Resource\StaffMemberView;
use App\Staff\Application\StaffAdministration;
use App\Staff\Application\StaffDirectory;

/**
 * @implements ProviderInterface<StaffMemberView>
 */
final readonly class StaffProvider implements ProviderInterface
{
    public function __construct(private StaffDirectory $staff, private StaffAdministration $administration, private StaffViews $views)
    {
    }

    /** @return list<StaffMemberView>|StaffMemberView */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array|StaffMemberView
    {
        if ($operation instanceof CollectionOperationInterface) {
            return array_map($this->views->of(...), $this->staff->all());
        }

        return $this->views->of($this->administration->find(StaffViews::personId($uriVariables)));
    }
}
