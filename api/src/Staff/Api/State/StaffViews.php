<?php

declare(strict_types=1);

namespace App\Staff\Api\State;

use App\Staff\Api\Resource\StaffMemberView;
use App\Staff\Application\StaffMember;
use App\Staff\Domain\WorkingTime;
use Psr\Clock\ClockInterface;

/** Builds the views with the earliest date for a change of the working time. */
final readonly class StaffViews
{
    public function __construct(private ClockInterface $clock)
    {
    }

    public function of(StaffMember $member): StaffMemberView
    {
        $today = $this->clock->now()->setTimezone(new \DateTimeZone('Europe/Berlin'));

        return StaffMemberView::of($member, WorkingTime::earliestChange($today)->format('Y-m-d'));
    }

    /** @param array<string, mixed> $uriVariables */
    public static function personId(array $uriVariables): string
    {
        $id = $uriVariables['id'] ?? '';

        return \is_string($id) ? $id : '';
    }
}
