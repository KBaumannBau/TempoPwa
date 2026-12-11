<?php

declare(strict_types=1);

namespace App\Staff\Domain;

/** A child only as month and year of birth ("MM/YYYY"), stored as the 1st of the month; never a name. */
final readonly class ChildBirthMonth
{
    private function __construct(public \DateTimeImmutable $month)
    {
    }

    public static function fromText(string $text): self
    {
        if (!preg_match('/^(0[1-9]|1[0-2])\/(20\d\d)$/', trim($text), $m)) {
            throw new \InvalidArgumentException('child_birth_month_invalid');
        }

        return new self(new \DateTimeImmutable(\sprintf('%s-%s-01', $m[2], $m[1])));
    }

    public static function fromDate(string $date): self
    {
        return new self(new \DateTimeImmutable(substr($date, 0, 7).'-01'));
    }

    public function text(): string
    {
        return $this->month->format('m/Y');
    }

    public function date(): string
    {
        return $this->month->format('Y-m-d');
    }
}
