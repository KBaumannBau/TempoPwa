<?php

declare(strict_types=1);

namespace App\TimeTracking\Application;

/** A clock event that the server does not take; the code is shown by the app (German text with tx there). */
final class ClockRejected extends \DomainException
{
    private function __construct(public readonly string $error, public readonly int $status)
    {
        parent::__construct($error);
    }

    /** More than 10 minutes after the server time (docs/pwa/offline.md, section 5) */
    public static function inFuture(): self
    {
        return new self('clock_event_in_future', 422);
    }

    /** Start and switch need an active site */
    public static function siteRequired(): self
    {
        return new self('site_required', 422);
    }

    public static function siteInvalid(): self
    {
        return new self('site_invalid', 422);
    }

    /** Same id as an earlier event, but other content */
    public static function conflict(): self
    {
        return new self('clock_event_conflict', 409);
    }

    public static function invalidTime(): self
    {
        return new self('client_time_invalid', 422);
    }

    public static function notFound(): self
    {
        return new self('clock_event_not_found', 404);
    }

    /** Only a running smoking break of the person can be undone */
    public static function notUndoable(): self
    {
        return new self('smoking_break_not_undoable', 409);
    }
}
