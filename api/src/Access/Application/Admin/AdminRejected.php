<?php

declare(strict_types=1);

namespace App\Access\Application\Admin;

/** An admin or staff office action that is not possible; the code is shown by the office (German text there). */
final class AdminRejected extends \DomainException
{
    private function __construct(public readonly string $error, public readonly int $status)
    {
        parent::__construct($error);
    }

    public static function notFound(): self
    {
        return new self('user_not_found', 404);
    }

    public static function unknownRole(): self
    {
        return new self('unknown_role', 422);
    }

    /** The admin would take away the own admin role or lock themselves out */
    public static function ownAccount(): self
    {
        return new self('own_account', 409);
    }

    public static function personnelNumberTaken(): self
    {
        return new self('personnel_number_taken', 409);
    }

    public static function emailTaken(): self
    {
        return new self('email_taken', 409);
    }

    public static function accountLocked(): self
    {
        return new self('account_locked', 409);
    }

    /** A conflict with the state, e.g. cost_center_taken, cost_center_archived */
    public static function conflict(string $code): self
    {
        return new self($code, 409);
    }

    public static function siteNotFound(): self
    {
        return new self('site_not_found', 404);
    }

    /** Input against a business rule, e.g. vacation_out_of_range, weekly_hours_out_of_range, working_time_too_early */
    public static function invalid(string $code): self
    {
        return new self($code, 422);
    }

    /** Nobody could manage users and rights any more */
    public static function adminLockout(): self
    {
        return new self('admin_lockout', 409);
    }
}
