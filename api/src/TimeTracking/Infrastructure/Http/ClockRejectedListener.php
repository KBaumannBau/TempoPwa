<?php

declare(strict_types=1);

namespace App\TimeTracking\Infrastructure\Http;

use App\TimeTracking\Application\ClockRejected;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/** Clock events the server does not take as problem+json with `code` (the outbox shows the reason, offline.md 4.2). */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: 10)]
final readonly class ClockRejectedListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        while (!$exception instanceof ClockRejected && $exception->getPrevious() !== null) {
            $exception = $exception->getPrevious();
        }
        if ($exception instanceof ClockRejected) {
            $event->setResponse(new JsonResponse([
                'type' => '/errors/clock/'.$exception->error,
                'title' => 'Not possible',
                'status' => $exception->status,
                'detail' => $exception->error,
                'code' => $exception->error,
            ], $exception->status, ['Content-Type' => 'application/problem+json', 'Cache-Control' => 'no-store']));
        }
    }
}
