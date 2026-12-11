<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Observability;

use Psr\Log\LoggerInterface;
use Monolog\Attribute\WithMonologChannel;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * One record per API request in the log channel "request" (docs/api/logging.md): method, route, status and
 * duration, plus the correlation fields of LogContextProcessor. Without query string and body.
 */
#[WithMonologChannel('request')]
final readonly class RequestLogListener
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    /** Last response listener: status is final, the database context (person, channel) is still set. */
    #[AsEventListener(event: KernelEvents::RESPONSE, priority: -1024)]
    public function onResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !str_starts_with($request->getPathInfo(), '/api')) {
            return;
        }
        $status = $event->getResponse()->getStatusCode();
        $started = $request->server->get('REQUEST_TIME_FLOAT');
        $route = $request->attributes->get('_route');

        $context = [
            'method' => $request->getMethod(),
            'path' => $request->getPathInfo(),
            'route' => \is_string($route) ? $route : null,
            'status' => $status,
            'duration_ms' => is_numeric($started) ? (int) round((microtime(true) - (float) $started) * 1000) : null,
        ];
        $message = 'HTTP {method} {path} {status}';

        match (true) {
            $status >= 500 => $this->logger->error($message, $context),
            $status >= 400 => $this->logger->notice($message, $context),
            default => $this->logger->info($message, $context),
        };
    }
}
