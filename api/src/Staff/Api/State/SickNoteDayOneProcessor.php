<?php

declare(strict_types=1);

namespace App\Staff\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Api\State\AdminContext;
use App\Staff\Api\Resource\SickNoteDayOneRequest;
use App\Staff\Api\Resource\StaffMemberView;
use App\Staff\Application\StaffAdministration;

/**
 * @implements ProcessorInterface<SickNoteDayOneRequest, StaffMemberView>
 */
final readonly class SickNoteDayOneProcessor implements ProcessorInterface
{
    public function __construct(private StaffAdministration $staff, private StaffViews $views)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): StaffMemberView
    {
        return $this->views->of($this->staff->setSickNoteDayOne(StaffViews::personId($uriVariables), $data->required));
    }
}
