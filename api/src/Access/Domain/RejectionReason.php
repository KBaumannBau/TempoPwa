<?php

declare(strict_types=1);

namespace App\Access\Domain;

/** Machine-readable reasons; the API returns them as `code`, the app shows its own translated text. */
enum RejectionReason: string
{
    case InvalidCredentials = 'invalid_credentials';
    case TemporarilyLocked = 'temporarily_locked';
    case AccountLocked = 'account_locked';
    case OneTimePasswordExpired = 'one_time_password_expired';
    case RegistrationExpired = 'registration_expired';
    case PasswordPolicyViolated = 'password_policy_violated';
    case DeviceSignedOut = 'device_signed_out';
    case Unauthenticated = 'unauthenticated';
    case OfficeSessionExpired = 'office_session_expired';
    case RegisterOnPhone = 'register_on_phone';
    case OfficeNotPermitted = 'office_not_permitted';
    case InvalidCode = 'invalid_code';
    case SecondFactorExpired = 'second_factor_expired';

    public function httpStatus(): int
    {
        return match ($this) {
            self::InvalidCredentials, self::InvalidCode, self::SecondFactorExpired, self::RegistrationExpired, self::DeviceSignedOut, self::Unauthenticated, self::OfficeSessionExpired => 401,
            self::AccountLocked, self::RegisterOnPhone, self::OfficeNotPermitted => 403,
            self::OneTimePasswordExpired => 410,
            self::PasswordPolicyViolated => 422,
            self::TemporarilyLocked => 429,
        };
    }
}
