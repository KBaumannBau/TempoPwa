<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Database;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Doctrine\DBAL\ParameterType;

final class RequestContextDriver extends AbstractDriverMiddleware
{
    /** Same as date.timezone of PHP (docker/php/myPhp.ini) */
    public const TIME_ZONE = 'Europe/Berlin';

    public function __construct(Driver $driver, private readonly RequestContext $context)
    {
        parent::__construct($driver);
    }

    public function connect(#[\SensitiveParameter] array $params): Connection
    {
        $connection = parent::connect($params);
        // "Today" in the database (current_date, valid_from/valid_to, the working day) is the German day, not the UTC
        // day; timestamptz values are stored in UTC either way (tempo-d3x)
        $connection->exec("SET TIME ZONE '".self::TIME_ZONE."'");
        // The same search path everywhere: by default it starts with "$user", and locally and in CI the user is called
        // "tempo" like the schema, on Supabase "postgres". Doctrine names tables of the current schema without schema,
        // so the migrations table would be "public.…" here and "…" there (missed on Supabase, 12.12.2026). Our own
        // tables are always written with their schema (tempo., audit.), functions set their own search_path.
        $connection->exec('SET search_path TO public');
        foreach ($this->context->statements() as [$sql, $values]) {
            $statement = $connection->prepare($sql);
            foreach ($values as $index => $value) {
                $statement->bindValue($index + 1, $value, ParameterType::STRING);
            }
            $statement->execute();
        }

        return $connection;
    }
}
