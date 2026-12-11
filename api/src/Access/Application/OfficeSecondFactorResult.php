<?php

declare(strict_types=1);

namespace App\Access\Application;

/** Office session after the second factor; recovery codes only right after setting up the second factor. */
final readonly class OfficeSecondFactorResult
{
    /** @param list<string> $recoveryCodes */
    public function __construct(public OfficeSignIn $signIn, public array $recoveryCodes = [])
    {
    }
}
