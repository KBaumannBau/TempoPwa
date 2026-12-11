<?php

declare(strict_types=1);

namespace App\Tests\Access\Domain;

use App\Access\Domain\OneTimePassword;
use PHPUnit\Framework\TestCase;

final class OneTimePasswordTest extends TestCase
{
    public function testFormatIsXxxxDashXxxxWithoutConfusableCharacters(): void
    {
        for ($i = 0; $i < 200; ++$i) {
            self::assertMatchesRegularExpression('/^[A-HJKMNP-Z2-9]{4}-[A-HJKMNP-Z2-9]{4}$/', OneTimePassword::generate()->value);
        }
    }

    public function testInputIsComparedWithoutCaseSpacesAndDashes(): void
    {
        self::assertSame('AB23CD45', OneTimePassword::normalize(' ab23 - cd45 '));
        self::assertSame(OneTimePassword::normalize('ab23cd45'), OneTimePassword::normalize('AB23-CD45'));
    }
}
