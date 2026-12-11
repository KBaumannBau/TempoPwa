<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Observability;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Takes or creates the request id first thing (before the database context and the firewall) and returns it in
 * the header X-Request-Id of every response and as `requestId` in every problem response (application/problem+json).
 */
final readonly class RequestIdListener
{
    public const ATTRIBUTE = '_request_id';

    public function __construct(private RequestIdHolder $holder)
    {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 512)]
    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $request = $event->getRequest();
        $id = RequestId::fromHeader($request->headers->get(RequestId::HEADER));
        $request->attributes->set(self::ATTRIBUTE, $id->value);
        $this->holder->set($id);
    }

    /** Late, so that problem responses of all sources (API Platform, access, security) are complete. */
    #[AsEventListener(event: KernelEvents::RESPONSE, priority: -512)]
    public function onResponse(ResponseEvent $event): void
    {
        $id = $event->getRequest()->attributes->get(self::ATTRIBUTE);
        if (!$event->isMainRequest() || !\is_string($id)) {
            return;
        }
        $response = $event->getResponse();
        $response->headers->set(RequestId::HEADER, $id);

        if (!str_starts_with((string) $response->headers->get('Content-Type'), 'application/problem+json')) {
            return;
        }
        $content = $response->getContent();
        $body = \is_string($content) ? json_decode($content, true) : null;
        if (\is_array($body) && !array_is_list($body)) {
            $body['requestId'] = $id;
            $response->setContent(json_encode($body, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE));
        }
    }
}
