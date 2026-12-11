<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Database;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Doctrine\DBAL\ParameterType;

final class RequestContextDriver extends AbstractDriverMiddleware
{
    public function __construct(Driver $driver, private readonly RequestContext $context)
    {
        parent::__construct($driver);
    }

    public function connect(#[\SensitiveParameter] array $params): Connection
    {
        $connection = parent::connect($params);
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
