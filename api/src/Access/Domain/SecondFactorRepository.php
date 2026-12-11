<?php

declare(strict_types=1);

namespace App\Access\Domain;

interface SecondFactorRepository
{
    public function add(SecondFactor $factor): void;

    /** The confirmed TOTP of the person, if any */
    public function findConfirmedTotp(string $personId): ?SecondFactor;

    /** @return list<SecondFactor> unconfirmed and not removed */
    public function findUnconfirmed(string $personId): array;
}
