<?php

declare(strict_types=1);

namespace App\Access\Infrastructure\Http;

use App\Access\Application\Admin\AdminRejected;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/** Admin actions that are not possible as problem+json with `code` (e.g. own_account), like the sign-in rejections. */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: 10)]
final readonly class AdminRejectedListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        while (!$exception instanceof AdminRejected && $exception->getPrevious() !== null) {
            $exception = $exception->getPrevious();
        }
        if ($exception instanceof AdminRejected) {
            $event->setResponse(new JsonResponse([
                'type' => '/errors/admin/'.$exception->error,
                'title' => 'Not possible',
                'status' => $exception->status,
                'detail' => $exception->error,
                'code' => $exception->error,
            ], $exception->status, ['Content-Type' => 'application/problem+json', 'Cache-Control' => 'no-store']));
        }
    }
}
