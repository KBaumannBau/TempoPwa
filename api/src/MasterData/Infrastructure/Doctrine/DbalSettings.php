<?php

declare(strict_types=1);

namespace App\MasterData\Infrastructure\Doctrine;

use App\MasterData\Application\Settings;
use Doctrine\DBAL\Connection;
use Symfony\Contracts\Service\ResetInterface;

/** Settings from tempo.setting, read once per request. */
final class DbalSettings implements Settings, ResetInterface
{
    /** @var array<string, mixed>|null */
    private ?array $values = null;

    public function __construct(private readonly Connection $connection)
    {
    }

    public function get(string $key): mixed
    {
        if ($this->values === null) {
            $this->values = [];
            foreach ($this->connection->fetchAllKeyValue('SELECT key, value FROM tempo.setting') as $name => $json) {
                $this->values[(string) $name] = \is_string($json) ? json_decode($json, true, 16, \JSON_THROW_ON_ERROR) : null;
            }
        }

        return $this->values[$key] ?? null;
    }

    public function int(string $key, int $default): int
    {
        $value = $this->get($key);

        return \is_int($value) ? $value : $default;
    }

    public function string(string $key, string $default): string
    {
        $value = $this->get($key);

        return \is_string($value) ? $value : $default;
    }

    public function reset(): void
    {
        $this->values = null;
    }
}
