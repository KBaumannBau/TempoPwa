<?php

declare(strict_types=1);

namespace App\Staff\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Api\State\AdminContext;
use App\Access\Api\Resource\IssuedLetterView;
use App\Access\Application\Admin\UserAdministration;

/**
 * @implements ProcessorInterface<null, IssuedLetterView>
 */
final readonly class StaffLetterProcessor implements ProcessorInterface
{
    public function __construct(private UserAdministration $users, private AdminContext $admin)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): IssuedLetterView
    {
        $letter = $this->users->issueLetter(StaffViews::personId($uriVariables), $this->admin->adminId());

        return new IssuedLetterView($letter->username, $letter->oneTimePassword, $letter->validUntil);
    }
}
