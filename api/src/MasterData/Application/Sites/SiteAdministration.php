<?php

declare(strict_types=1);

namespace App\MasterData\Application\Sites;

use App\Access\Application\Admin\AdminRejected;
use App\Access\Application\UnitOfWork;
use App\MasterData\Domain\Site;
use App\MasterData\Domain\SiteAssignment;
use App\MasterData\Domain\SiteAssignmentRepository;
use App\MasterData\Domain\SiteRepository;
use App\MasterData\Domain\SiteRole;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Sites in the office (TempoVibe PcBaustellen, Anlegen, PcArchiv; store: baustelleAnlegen, baustelleAendern, archivieren):
 * - the cost center is unique, also against the archive; a site manager is required, a site foreman is optional
 *   (a foreman can be the responsible one, he then gets the site foreman's screens)
 * - a change of the responsible person applies from today: the old assignment ends yesterday, nothing is deleted
 * - archived sites are not offered in the app any more; restoring brings them back (e.g. warranty work).
 *   "Only without open days" comes with the hours chain (Phase 2).
 */
final readonly class SiteAdministration
{
    private const SITE_FOREMAN_ROLES = ['site_foreman', 'foreman'];

    public function __construct(
        private SiteRepository $sites,
        private SiteAssignmentRepository $assignments,
        private SiteDirectory $directory,
        private UnitOfWork $unitOfWork,
        private ClockInterface $clock,
    ) {
    }

    public function create(NewSite $new, string $by): SiteSummary
    {
        $existing = $this->sites->findByCostCenter($new->costCenter);
        if ($existing !== null) {
            throw AdminRejected::conflict($existing->isArchived() ? 'cost_center_archived' : 'cost_center_taken');
        }
        $this->assertHasRole($new->siteManagerId, ['site_manager'], 'site_manager_invalid');
        if ($new->siteForemanId !== null) {
            $this->assertHasRole($new->siteForemanId, self::SITE_FOREMAN_ROLES, 'site_foreman_invalid');
        }
        $now = $this->clock->now();
        $id = Uuid::v4()->toRfc4122();
        try {
            $site = Site::create($id, $new->costCenter, $new->street, $new->postalCode.' '.$new->city, $new->description, $new->locationCheck, null, $by, $now);
        } catch (\InvalidArgumentException) {
            throw AdminRejected::invalid('cost_center_invalid');
        }
        $this->sites->add($site);
        $today = $this->today();
        $this->assignments->add(SiteAssignment::grant(Uuid::v4()->toRfc4122(), $new->siteManagerId, $id, SiteRole::SiteManager, $today, $by, $now));
        if ($new->siteForemanId !== null) {
            $this->assignments->add(SiteAssignment::grant(Uuid::v4()->toRfc4122(), $new->siteForemanId, $id, SiteRole::SiteForeman, $today, $by, $now));
        }
        $this->unitOfWork->commit();

        return $this->find($id);
    }

    /** New responsible site manager or site foreman from today; null removes the site foreman (the site manager is required) */
    public function assign(string $siteId, SiteRole $role, ?string $personId, string $by): SiteSummary
    {
        $this->site($siteId);
        if ($role === SiteRole::SiteManager) {
            $this->assertHasRole($personId ?? throw AdminRejected::invalid('site_manager_required'), ['site_manager'], 'site_manager_invalid');
        } elseif ($personId !== null) {
            $this->assertHasRole($personId, self::SITE_FOREMAN_ROLES, 'site_foreman_invalid');
        }
        $today = $this->today();
        $open = $this->assignments->openOnSite($siteId, $role, $today);
        if ($personId !== null && \count($open) === 1 && $open[0]->personId() === $personId && $open[0]->isValidOn($today)) {
            return $this->find($siteId);
        }
        foreach ($open as $assignment) {
            $assignment->endBefore($today);
        }
        if ($personId !== null) {
            $this->assignments->add(SiteAssignment::grant(Uuid::v4()->toRfc4122(), $personId, $siteId, $role, $today, $by, $this->clock->now()));
        }
        $this->unitOfWork->commit();

        return $this->find($siteId);
    }

    public function archive(string $siteId, string $by): SiteSummary
    {
        $this->site($siteId)->archive($by, $this->clock->now());
        $this->unitOfWork->commit();

        return $this->find($siteId);
    }

    public function restore(string $siteId): SiteSummary
    {
        $this->site($siteId)->restore();
        $this->unitOfWork->commit();

        return $this->find($siteId);
    }

    public function find(string $siteId): SiteSummary
    {
        return $this->directory->find($siteId) ?? throw AdminRejected::siteNotFound();
    }

    private function site(string $siteId): Site
    {
        if (!Uuid::isValid($siteId)) {
            throw AdminRejected::siteNotFound();
        }

        return $this->sites->find($siteId) ?? throw AdminRejected::siteNotFound();
    }

    /** @param list<string> $roles */
    private function assertHasRole(string $personId, array $roles, string $code): void
    {
        foreach ($this->directory->withRole(...$roles) as $person) {
            if ($person->personId === $personId) {
                return;
            }
        }

        throw AdminRejected::invalid($code);
    }

    private function today(): \DateTimeImmutable
    {
        return $this->clock->now()->setTimezone(new \DateTimeZone('Europe/Berlin'))->setTime(0, 0);
    }
}
