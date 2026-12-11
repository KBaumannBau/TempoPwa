<?php

declare(strict_types=1);

namespace App\Access\Application;

/**
 * Protocol of sign-ins in the audit log (ADR 0005 step 8, audit.sign_in): channel, event and details such as the
 * second factor or the reason of a rejection. Never passwords, codes or tokens.
 */
interface SignInLog
{
    public const MOBILE = 'mobile';
    public const OFFICE = 'office';

    public const SIGNED_IN = 'signed_in';
    public const FAILED = 'sign_in_failed';
    public const SECOND_FACTOR_FAILED = 'second_factor_failed';
    public const SECOND_FACTOR_SET_UP = 'second_factor_set_up';
    public const SIGNED_OUT = 'signed_out';
    public const SESSION_ENDED = 'session_ended';

    /** @param array<string, string|bool|int|null> $detail */
    public function record(?string $personId, string $channel, string $event, array $detail = []): void;
}
