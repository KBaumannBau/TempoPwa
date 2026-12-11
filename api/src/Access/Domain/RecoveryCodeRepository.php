<?php

declare(strict_types=1);

namespace App\Access\Domain;

interface RecoveryCodeRepository
{
    public function add(RecoveryCode $code): void;

    /** @return list<RecoveryCode> */
    public function findOpen(string $personId): array;
}
