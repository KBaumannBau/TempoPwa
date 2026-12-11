<?php

declare(strict_types=1);

namespace App\Access\Application;

use App\Access\Domain\Account;
use App\Access\Domain\Invitation;

/** Result of a successful password check: the own password, or the one-time password of an open letter. */
final readonly class CheckedCredentials
{
    private function __construct(public Account $account, public ?Invitation $invitation)
    {
    }

    public static function ownPassword(Account $account): self
    {
        return new self($account, null);
    }

    public static function oneTimePassword(Account $account, Invitation $invitation): self
    {
        return new self($account, $invitation);
    }

    public function isOneTimePassword(): bool
    {
        return $this->invitation !== null;
    }
}
