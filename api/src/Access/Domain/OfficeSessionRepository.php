<?php

declare(strict_types=1);

namespace App\Access\Domain;

interface OfficeSessionRepository
{
    public function find(string $id): ?OfficeSession;

    public function add(OfficeSession $session): void;

    /** @return list<OfficeSession> */
    public function findOpenForPerson(string $personId): array;
}
