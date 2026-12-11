<?php

declare(strict_types=1);

namespace App\Access\Domain;

interface AccountRepository
{
    public function findByUsername(Username $username): ?Account;

    /** Case-insensitive */
    public function findByEmail(string $email): ?Account;

    public function findByPersonId(string $personId): ?Account;

    public function add(Account $account): void;
}
