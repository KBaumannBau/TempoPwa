<?php

declare(strict_types=1);

namespace App\Authorization\Domain;

/** Where a permission applies (TempoVibe rechte.ts, Bereich): everywhere, on own sites only, or for oneself only. */
enum Scope: string
{
    case All = 'all';
    case OwnSites = 'own_sites';
    case Self = 'self';

    /** The wider of two scopes (a person with several roles gets the widest one). */
    public function widest(?self $other): self
    {
        return $other === null || $this->rank() >= $other->rank() ? $this : $other;
    }

    public function symbol(): string
    {
        return match ($this) {
            self::All => '●',
            self::OwnSites => '◐',
            self::Self => '○',
        };
    }

    private function rank(): int
    {
        return match ($this) {
            self::All => 3,
            self::OwnSites => 2,
            self::Self => 1,
        };
    }
}
