<?php

declare(strict_types=1);

namespace App\Access\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Api\Resource\OfficeUser;
use App\Access\Api\Resource\UserRoleRequest;
use App\Access\Application\Admin\UserAdministration;

/**
 * @implements ProcessorInterface<UserRoleRequest, OfficeUser>
 */
final readonly class SetUserRoleProcessor implements ProcessorInterface
{
    public function __construct(private UserAdministration $users, private AdminContext $admin)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OfficeUser
    {
        return OfficeUser::of($this->users->changeRole(AdminContext::personId($uriVariables), $data->role, $this->admin->adminId()));
    }
}
