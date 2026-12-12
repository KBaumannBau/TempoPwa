<?php

declare(strict_types=1);

namespace App\MasterData\Domain;

/**
 * A person in a role on a site from a day on (tempo.person_site_role). Ended by valid_to, never deleted.
 */
class SiteAssignment
{
    private ?\DateTimeImmutable $validTo = null;

    private function __construct(
        private string $id,
        private string $personId,
        private string $siteId,
        private SiteRole $role,
        private \DateTimeImmutable $validFrom,
        private ?string $grantedBy,
        private \DateTimeImmutable $grantedAt,
    ) {
    }

    public static function grant(string $id, string $personId, string $siteId, SiteRole $role, \DateTimeImmutable $validFrom, ?string $grantedBy, \DateTimeImmutable $now): self
    {
        return new self($id, $personId, $siteId, $role, $validFrom->setTime(0, 0), $grantedBy, $now);
    }

    /** The last day in the role (inclusive); the day before the start cancels an assignment that has not begun */
    public function end(\DateTimeImmutable $lastDay): void
    {
        $lastDay = $lastDay->setTime(0, 0);
        if ($lastDay < $this->validFrom->modify('-1 day')) {
            throw new \InvalidArgumentException('An assignment cannot end before it starts.');
        }
        $this->validTo = $lastDay;
    }

    /** Ends the assignment so that it no longer applies from $day on (cancelled if it starts on $day or later) */
    public function endBefore(\DateTimeImmutable $day): void
    {
        $day = $day->setTime(0, 0);
        $this->end($this->validFrom < $day ? $day->modify('-1 day') : $this->validFrom->modify('-1 day'));
    }

    public function isValidOn(\DateTimeImmutable $day): bool
    {
        $day = $day->setTime(0, 0);

        return $this->validFrom <= $day && ($this->validTo === null || $this->validTo >= $day);
    }

    public function id(): string
    {
        return $this->id;
    }

    public function personId(): string
    {
        return $this->personId;
    }

    public function siteId(): string
    {
        return $this->siteId;
    }

    public function role(): SiteRole
    {
        return $this->role;
    }

    public function validFrom(): \DateTimeImmutable
    {
        return $this->validFrom;
    }

    public function validTo(): ?\DateTimeImmutable
    {
        return $this->validTo;
    }

    public function grantedBy(): ?string
    {
        return $this->grantedBy;
    }

    public function grantedAt(): \DateTimeImmutable
    {
        return $this->grantedAt;
    }
}
