<?php

declare(strict_types=1);

namespace App\Tests\System\Observability;

use App\System\Infrastructure\Database\Channel;
use App\System\Infrastructure\Database\RequestContext;
use App\System\Infrastructure\Observability\LogContextProcessor;
use App\System\Infrastructure\Observability\RequestId;
use App\System\Infrastructure\Observability\RequestIdHolder;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;

final class LogContextProcessorTest extends TestCase
{
    public function testRecordGetsRequestIdChannelAndPerson(): void
    {
        $holder = new RequestIdHolder();
        $holder->set(RequestId::fromHeader('req-12345678'));
        $context = new RequestContext();
        $context->activate(Channel::Office, 'req-12345678');
        $context->identify('00000000-0000-4000-8000-000000001017', Channel::Office);

        $record = (new LogContextProcessor($holder, $context))($this->record(['keep' => 'me']));

        self::assertSame(['keep' => 'me', 'request_id' => 'req-12345678', 'channel' => 'office', 'person_id' => '00000000-0000-4000-8000-000000001017'], $record->extra);
    }

    public function testOutsideARequestNothingIsAdded(): void
    {
        $holder = new RequestIdHolder();
        $holder->set(RequestId::generate());
        $holder->reset();

        $record = (new LogContextProcessor($holder, new RequestContext()))($this->record([]));

        self::assertSame([], $record->extra);
    }

    /** @param array<string, string> $extra */
    private function record(array $extra): LogRecord
    {
        return new LogRecord(new \DateTimeImmutable(), 'app', Level::Info, 'test', [], $extra);
    }
}
