<?php

declare(strict_types=1);

namespace App\Tests\Access\Api;

use ApiPlatform\Test\Client;
use App\Access\Domain\Totp;
use Doctrine\DBAL\Connection;

/**
 * Office sign-in for API tests: password, then the code of the second factor (set up on the first sign-in).
 * The secret of each person is remembered from the setup answer.
 */
final class OfficeSignIn
{
    /** @var array<string, string> login => Base32 secret */
    private static array $secrets = [];

    public static function reset(): void
    {
        self::$secrets = [];
    }

    /** @return array<string, mixed> the answer of the second step */
    public static function signIn(Client $client, Connection $db, string $login, string $password): array
    {
        $first = $client->request('POST', '/api/office/auth/login', ['json' => ['login' => $login, 'password' => $password], 'headers' => ['Accept' => 'application/json']])->toArray();
        $setup = $first['secondFactorSetup'] ?? null;
        if (\is_array($setup) && \is_string($setup['secret'] ?? null)) {
            self::$secrets[$login] = str_replace(' ', '', $setup['secret']);
        }

        return $client->request('POST', '/api/office/auth/second-factor', ['json' => ['code' => self::code($db, $login)], 'headers' => ['Accept' => 'application/json']])->toArray();
    }

    /** Next valid code: a code works only once, so take the step after the last used one */
    public static function code(Connection $db, string $login): string
    {
        $last = $db->fetchOne('SELECT max(last_used_step) FROM tempo.second_factor WHERE removed_at IS NULL');
        $step = max(Totp::step(new \DateTimeImmutable()) - 1, \is_numeric($last) ? (int) $last + 1 : 0);

        return Totp::codeAt(self::$secrets[$login] ?? throw new \LogicException('No second factor set up for '.$login), $step);
    }

    public static function secret(string $login): string
    {
        return self::$secrets[$login];
    }
}
