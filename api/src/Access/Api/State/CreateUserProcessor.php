<?php

declare(strict_types=1);

namespace App\Access\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Api\Resource\NewUserRequest;
use App\Access\Api\Resource\OfficeUser;
use App\Access\Application\Admin\NewUser;
use App\Access\Application\Admin\UserAdministration;

/**
 * @implements ProcessorInterface<NewUserRequest, OfficeUser>
 */
final readonly class CreateUserProcessor implements ProcessorInterface
{
    public function __construct(private UserAdministration $users, private AdminContext $admin)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OfficeUser
    {
        $email = $data->email !== null && trim($data->email) !== '' ? $data->email : null;

        return OfficeUser::of($this->users->create(
            new NewUser(trim($data->personnelNumber), trim($data->firstName), trim($data->lastName), $email, $data->role, $data->employmentType),
            $this->admin->adminId(),
        ));
    }
}
