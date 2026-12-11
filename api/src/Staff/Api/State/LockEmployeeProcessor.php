<?php

declare(strict_types=1);

namespace App\Staff\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Api\State\AdminContext;
use App\Access\Application\Admin\UserAdministration;
use App\Staff\Api\Resource\StaffMemberView;
use App\Staff\Application\StaffAdministration;

/**
 * @implements ProcessorInterface<null, StaffMemberView>
 */
final readonly class LockEmployeeProcessor implements ProcessorInterface
{
    public function __construct(private UserAdministration $users, private StaffAdministration $staff, private AdminContext $admin, private StaffViews $views)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): StaffMemberView
    {
        $id = StaffViews::personId($uriVariables);
        $this->users->lock($id, $this->admin->adminId());

        return $this->views->of($this->staff->find($id));
    }
}
