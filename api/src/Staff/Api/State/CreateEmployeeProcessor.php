<?php

declare(strict_types=1);

namespace App\Staff\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Api\State\AdminContext;
use App\Staff\Api\Resource\NewEmployeeRequest;
use App\Staff\Api\Resource\StaffMemberView;
use App\Staff\Application\NewEmployee;
use App\Staff\Application\StaffAdministration;
use App\Staff\Domain\EmploymentType;

/**
 * @implements ProcessorInterface<NewEmployeeRequest, StaffMemberView>
 */
final readonly class CreateEmployeeProcessor implements ProcessorInterface
{
    public function __construct(private StaffAdministration $staff, private AdminContext $admin, private StaffViews $views)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): StaffMemberView
    {
        return $this->views->of($this->staff->create(new NewEmployee(
            trim($data->firstName), trim($data->lastName), EmploymentType::from($data->employmentType), $data->role,
            new \DateTimeImmutable($data->entryDate), $data->email, $data->contactPhone !== null && trim($data->contactPhone) !== '' ? trim($data->contactPhone) : null,
        ), $this->admin->adminId()));
    }
}
