<?php

declare(strict_types=1);

namespace App\MasterData\Domain;

/**
 * Construction site (table tempo.site, TempoVibe Baustelle). The cost center also goes into the export.
 * Latitude and longitude are the site's position for the comparison when clocking, never a person's.
 * A site is archived, not deleted (only without open days, checked with the hours chain).
 */
class Site
{
    public const DEFAULT_RADIUS_METERS = 300;

    private ?\DateTimeImmutable $archivedAt = null;
    private ?string $archivedBy = null;

    private function __construct(
        private string $id,
        private string $costCenter,
        private ?string $street,
        private ?string $postalCodeCity,
        private ?string $description,
        private ?string $latitude,
        private ?string $longitude,
        private int $radiusMeters,
        private bool $locationCheck,
        private ?string $plannedHours,
        private \DateTimeImmutable $createdAt,
        private ?string $createdBy,
    ) {
    }

    public static function create(
        string $id,
        string $costCenter,
        ?string $street,
        ?string $postalCodeCity,
        ?string $description,
        bool $locationCheck,
        ?string $plannedHours,
        ?string $createdBy,
        \DateTimeImmutable $now,
    ): self {
        $costCenter = trim($costCenter);
        if ($costCenter === '' || !preg_match('/^[0-9A-Za-z-]{1,12}$/', $costCenter)) {
            throw new \InvalidArgumentException('Cost center must be 1 to 12 letters or digits.');
        }

        return new self($id, $costCenter, $street, $postalCodeCity, $description, null, null, self::DEFAULT_RADIUS_METERS, $locationCheck, $plannedHours, $now, $createdBy);
    }

    /** Position of the site and the radius for the location check when clocking */
    public function locate(float $latitude, float $longitude, int $radiusMeters = self::DEFAULT_RADIUS_METERS): void
    {
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180 || $radiusMeters <= 0) {
            throw new \InvalidArgumentException('Invalid site position.');
        }
        $this->latitude = number_format($latitude, 6, '.', '');
        $this->longitude = number_format($longitude, 6, '.', '');
        $this->radiusMeters = $radiusMeters;
    }

    public function archive(?string $by, \DateTimeImmutable $now): void
    {
        if ($this->archivedAt === null) {
            $this->archivedAt = $now;
            $this->archivedBy = $by;
        }
    }

    /** Back to the active list, e.g. for warranty work */
    public function restore(): void
    {
        $this->archivedAt = null;
        $this->archivedBy = null;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function costCenter(): string
    {
        return $this->costCenter;
    }

    public function street(): ?string
    {
        return $this->street;
    }

    public function postalCodeCity(): ?string
    {
        return $this->postalCodeCity;
    }

    public function description(): ?string
    {
        return $this->description;
    }

    public function latitude(): ?float
    {
        return $this->latitude === null ? null : (float) $this->latitude;
    }

    public function longitude(): ?float
    {
        return $this->longitude === null ? null : (float) $this->longitude;
    }

    public function radiusMeters(): int
    {
        return $this->radiusMeters;
    }

    public function hasLocationCheck(): bool
    {
        return $this->locationCheck;
    }

    public function plannedHours(): ?string
    {
        return $this->plannedHours;
    }

    public function isArchived(): bool
    {
        return $this->archivedAt !== null;
    }

    public function archivedAt(): ?\DateTimeImmutable
    {
        return $this->archivedAt;
    }

    public function archivedBy(): ?string
    {
        return $this->archivedBy;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function createdBy(): ?string
    {
        return $this->createdBy;
    }
}
