<?php

declare(strict_types=1);

namespace App\Staff\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Api\State\AdminContext;
use App\Staff\Api\Resource\EmployeeChangesRequest;
use App\Staff\Api\Resource\StaffMemberView;
use App\Staff\Application\EmployeeChanges;
use App\Staff\Application\StaffAdministration;
use App\Staff\Domain\ChildBirthMonth;

/**
 * @implements ProcessorInterface<EmployeeChangesRequest, StaffMemberView>
 */
final readonly class ChangeEmployeeProcessor implements ProcessorInterface
{
    public function __construct(private StaffAdministration $staff, private AdminContext $admin, private StaffViews $views)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): StaffMemberView
    {
        $phone = $data->contactPhone !== null && trim($data->contactPhone) !== '' ? trim($data->contactPhone) : null;
        $changes = new EmployeeChanges(
            $phone, $data->email, $data->exitDate !== null && $data->exitDate !== '' ? new \DateTimeImmutable($data->exitDate) : null,
            $data->under18, $data->singleParent, $data->usesApp, $data->vacationDaysPerYear,
            array_map(ChildBirthMonth::fromText(...), $data->children),
        );

        return $this->views->of($this->staff->change(StaffViews::personId($uriVariables), $changes, $this->admin->adminId()));
    }
}
