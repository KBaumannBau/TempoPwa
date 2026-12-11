<?php

declare(strict_types=1);

namespace App\Access\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Api\Resource\OfficeUser;
use App\Access\Application\Admin\UserAdministration;

/**
 * @implements ProcessorInterface<null, OfficeUser>
 */
final readonly class LockUserProcessor implements ProcessorInterface
{
    public function __construct(private UserAdministration $users, private AdminContext $admin)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OfficeUser
    {
        return OfficeUser::of($this->users->lock(AdminContext::personId($uriVariables), $this->admin->adminId()));
    }
}
