<?php

declare(strict_types=1);

namespace App\Authorization\Domain;

/** What a check refers to: a site (scope own sites) or a person (scope self). Without target: allowed at all? */
final readonly class Target
{
    private function __construct(public ?string $siteId, public ?string $personId)
    {
    }

    public static function site(string $siteId): self
    {
        return new self($siteId, null);
    }

    public static function person(string $personId): self
    {
        return new self(null, $personId);
    }
}
