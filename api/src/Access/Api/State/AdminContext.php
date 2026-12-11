<?php

declare(strict_types=1);

namespace App\Access\Api\State;

use App\Access\Infrastructure\Security\CurrentOfficeSession;

/** The signed-in admin and the person from the address of an admin operation. */
final readonly class AdminContext
{
    public function __construct(private CurrentOfficeSession $session)
    {
    }

    public function adminId(): string
    {
        return $this->session->require()->personId;
    }

    /** @param array<string, mixed> $uriVariables */
    public static function personId(array $uriVariables): string
    {
        $id = $uriVariables['id'] ?? '';

        return \is_string($id) ? $id : '';
    }
}
