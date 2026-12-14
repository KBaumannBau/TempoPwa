<?php

declare(strict_types=1);

namespace App\MasterData\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Access\Infrastructure\Security\CurrentOfficeSession;
use App\MasterData\Api\Resource\OfficeOverview;
use App\MasterData\Api\Resource\OverviewSiteView;
use App\MasterData\Application\Sites\SiteDirectory;
use App\MasterData\Domain\SiteRole;
use App\TimeTracking\Api\Resource\CrewMemberView;
use App\TimeTracking\Application\CrewQuery;
use Psr\Clock\ClockInterface;

/**
 * @implements ProviderInterface<OfficeOverview>
 */
final readonly class OverviewProvider implements ProviderInterface
{
    public const SITE_FOREMAN = 'office_site_foreman_overview';
    public const SITE_MANAGER = 'office_site_manager_overview';

    public function __construct(private SiteDirectory $directory, private CurrentOfficeSession $session, private ClockInterface $clock, private CrewQuery $crew)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): OfficeOverview
    {
        $role = $operation->getName() === self::SITE_MANAGER ? SiteRole::SiteManager : SiteRole::SiteForeman;
        $sites = $this->directory->responsibleFor($this->session->require()->personId, $role->value);
        $today = $this->clock->now()->setTimezone(new \DateTimeZone('Europe/Berlin'))->format('Y-m-d');

        $crew = $this->crew->today(array_map(static fn ($s): string => $s->id, $sites));

        return new OfficeOverview($today, array_map(OverviewSiteView::of(...), $sites), array_map(CrewMemberView::of(...), $crew));
    }
}
