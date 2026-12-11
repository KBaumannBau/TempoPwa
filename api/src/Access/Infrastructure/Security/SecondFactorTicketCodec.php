<?php

declare(strict_types=1);

namespace App\Access\Infrastructure\Security;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Signed proof (HMAC-SHA-256 with the app secret) that the password was correct; lives 10 minutes in the cookie
 * tempo_office_second_factor and allows only the second step: POST /api/office/auth/second-factor.
 */
final readonly class SecondFactorTicketCodec
{
    public const TTL_SECONDS = 600;

    public function __construct(
        #[Autowire('%kernel.secret%')] #[\SensitiveParameter] private string $secret,
        private ClockInterface $clock,
    ) {
    }

    public function encode(string $personId): string
    {
        $payload = self::base64Url((string) json_encode(['p' => $personId, 'e' => $this->clock->now()->getTimestamp() + self::TTL_SECONDS], \JSON_THROW_ON_ERROR));

        return $payload.'.'.$this->sign($payload);
    }

    /** The person id, or null if the ticket is missing, forged or expired */
    public function decode(?string $token): ?string
    {
        $parts = explode('.', (string) $token, 2);
        if (\count($parts) !== 2 || !hash_equals($this->sign($parts[0]), $parts[1])) {
            return null;
        }
        $data = json_decode((string) base64_decode(strtr($parts[0], '-_', '+/'), true), true);
        if (!\is_array($data) || !\is_string($data['p'] ?? null) || !\is_int($data['e'] ?? null) || $data['e'] < $this->clock->now()->getTimestamp()) {
            return null;
        }

        return $data['p'];
    }

    private function sign(string $payload): string
    {
        return self::base64Url(hash_hmac('sha256', 'access-second-factor:'.$payload, $this->secret, true));
    }

    private static function base64Url(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
