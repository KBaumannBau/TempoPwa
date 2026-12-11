<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Database;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsMiddleware;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;

/** Applies the request context to every connection that is opened while it is active. */
#[AsMiddleware]
final readonly class RequestContextMiddleware implements Middleware
{
    public function __construct(private RequestContext $context)
    {
    }

    public function wrap(Driver $driver): Driver
    {
        return new RequestContextDriver($driver, $this->context);
    }
}
