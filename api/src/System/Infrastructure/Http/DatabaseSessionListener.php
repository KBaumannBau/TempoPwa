<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Http;

use App\Access\Infrastructure\Security\AuthenticatedOfficeUser;
use App\Access\Infrastructure\Security\AuthenticatedUser;
use App\System\Infrastructure\Database\Channel;
use App\System\Infrastructure\Database\DatabaseSession;
use App\System\Infrastructure\Observability\RequestIdListener;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\FinishRequestEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Sets the database context for every API request, centrally (CLAUDE.md, row level security):
 * before the firewall the role tempo_app (so even the sign-in runs without owner rights), after it the person.
 */
final readonly class DatabaseSessionListener
{
    public function __construct(private DatabaseSession $session, private Security $security)
    {
    }

    /** Before the firewall (priority 8). */
    #[AsEventListener(event: KernelEvents::REQUEST, priority: 300)]
    public function activate(RequestEvent $event): void
    {
        $path = $event->getRequest()->getPathInfo();
        if (!$event->isMainRequest() || !str_starts_with($path, '/api')) {
            return;
        }
        $requestId = $event->getRequest()->attributes->get(RequestIdListener::ATTRIBUTE);
        $this->session->activate(Channel::fromPath($path), \is_string($requestId) ? $requestId : null);
    }

    /** After the firewall: the authenticators have run (the firewall is lazy, getUser() resolves it). */
    #[AsEventListener(event: KernelEvents::REQUEST, priority: 7)]
    public function identify(RequestEvent $event): void
    {
        if (!$event->isMainRequest() || !str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            return;
        }
        $user = $this->security->getUser();
        match (true) {
            $user instanceof AuthenticatedUser => $this->session->identify($user->personId, Channel::Mobile),
            $user instanceof AuthenticatedOfficeUser => $this->session->identify($user->personId, Channel::Office),
            default => null,
        };
    }

    #[AsEventListener(event: KernelEvents::FINISH_REQUEST, priority: -1024)]
    public function finish(FinishRequestEvent $event): void
    {
        if ($event->isMainRequest()) {
            $this->session->clear();
        }
    }

    #[AsEventListener(event: KernelEvents::TERMINATE)]
    public function terminate(TerminateEvent $event): void
    {
        $this->session->clear();
    }
}
