<?php

declare(strict_types=1);

namespace App\Tests\System\Observability;

use App\System\Infrastructure\Observability\RequestId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RequestIdTest extends TestCase
{
    public function testWellFormedIdOfTheClientIsKept(): void
    {
        self::assertSame('01938f3e-7c1a-7b2e-9f00-3c2d1e0a4b5c', RequestId::fromHeader('01938f3e-7c1a-7b2e-9f00-3c2d1e0a4b5c')->value);
        self::assertSame('0a33f828f227749739d8919e89b1a3e0', RequestId::fromHeader(' 0a33f828f227749739d8919e89b1a3e0 ')->value, 'nginx $request_id');
    }

    /** @return iterable<string, array{?string}> */
    public static function unusable(): iterable
    {
        yield 'missing' => [null];
        yield 'empty' => [''];
        yield 'too short' => ['abc'];
        yield 'too long' => [str_repeat('a', 129)];
        yield 'log injection' => ["abcdefgh\nERROR fake"];
        yield 'sql and spaces' => ["x'; DROP TABLE person; --"];
    }

    #[DataProvider('unusable')]
    public function testUnusableIdIsReplacedByANewUuidV7(?string $header): void
    {
        $id = RequestId::fromHeader($header)->value;

        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $id);
        self::assertNotSame($id, RequestId::generate()->value);
    }
}
