<?php

declare(strict_types=1);

namespace App\Access\Domain;

/** Why an office session ended. */
enum OfficeSessionEnd: string
{
    case SignedOut = 'signed_out';
    /** No request for longer than the idle timeout */
    case Idle = 'idle';
    /** Maximum duration reached */
    case Expired = 'expired';
    /** Ended by the admin: access locked or second factor reset */
    case Revoked = 'revoked';
}
