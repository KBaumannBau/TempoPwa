<?php

declare(strict_types=1);

namespace App\Access\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Access\Api\Resource\TechnicalLogChange;
use App\Access\Api\Resource\TechnicalLogEntryView;
use App\Access\Application\Admin\TechnicalLog;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @implements ProviderInterface<TechnicalLogEntryView>
 */
final readonly class TechnicalLogProvider implements ProviderInterface
{
    public function __construct(private TechnicalLog $log, private RequestStack $requests)
    {
    }

    /** @return list<TechnicalLogEntryView> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $limit = $this->requests->getCurrentRequest()?->query->getInt('limit', 200) ?? 200;

        return array_map(static fn ($e): TechnicalLogEntryView => new TechnicalLogEntryView(
            $e->id, $e->occurredAt, $e->actor, $e->channel, $e->action, $e->table, $e->subject, $e->event,
            array_map(static fn (array $c): TechnicalLogChange => new TechnicalLogChange($c['field'], $c['old'], $c['new']), $e->changes),
        ), $this->log->recent($limit));
    }
}
