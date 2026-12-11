<?php

declare(strict_types=1);

namespace App\Staff\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Api\State\AdminContext;
use App\Staff\Api\Resource\StaffMemberView;
use App\Staff\Api\Resource\WorkingTimeRequest;
use App\Staff\Application\StaffAdministration;
use App\Staff\Domain\EmploymentType;

/**
 * @implements ProcessorInterface<WorkingTimeRequest, StaffMemberView>
 */
final readonly class ChangeWorkingTimeProcessor implements ProcessorInterface
{
    public function __construct(private StaffAdministration $staff, private AdminContext $admin, private StaffViews $views)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): StaffMemberView
    {
        return $this->views->of($this->staff->changeWorkingTime(
            StaffViews::personId($uriVariables), new \DateTimeImmutable($data->validFrom), EmploymentType::from($data->employmentType), $data->weeklyHours, $this->admin->adminId(),
        ));
    }
}
