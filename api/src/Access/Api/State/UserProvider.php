<?php

declare(strict_types=1);

namespace App\Access\Api\State;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Access\Api\Resource\OfficeUser;
use App\Access\Application\Admin\UserAdministration;
use App\Access\Application\Admin\UserDirectory;

/**
 * @implements ProviderInterface<OfficeUser>
 */
final readonly class UserProvider implements ProviderInterface
{
    public function __construct(private UserDirectory $directory, private UserAdministration $users)
    {
    }

    /** @return list<OfficeUser>|OfficeUser */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array|OfficeUser
    {
        if ($operation instanceof CollectionOperationInterface) {
            return array_map(OfficeUser::of(...), $this->directory->all());
        }

        return OfficeUser::of($this->users->find(AdminContext::personId($uriVariables)));
    }
}
