<?php

declare(strict_types=1);

namespace App\MasterData\Infrastructure\Console;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Sites, roles per site, working time and vacation entitlement of the demo (TempoVibe src/domain/seed.ts) for the
 * test users (tempo:dev:seed-test-users). Repeatable; dev and test only.
 */
#[AsCommand(name: 'tempo:dev:seed-master-data', description: 'Baustellen, Rollen je Baustelle, Arbeitszeit und Urlaub der Demo anlegen (nur dev/test)')]
final readonly class SeedMasterDataCommand
{
    private const SINCE = '2019-04-01';

    /** cost center, street, postal code and city, description, location check, planned hours, archived */
    private const SITES = [
        ['25050', 'Achleitnerstraße 8', '81545 München', 'Neubau Mehrfamilienhaus, Rohbau', true, '2520', false],
        ['25062', 'Rosenheimer Landstraße 14', '85521 Ottobrunn', 'Anbau Kindergarten', true, '640', false],
        ['25075', 'Alpenveilchenstraße 56a', '81549 München', 'Sanierung Wohnanlage, Kellergeschoss', true, '1800', false],
        ['24031', 'Wendelsteinstraße 3', '83026 Rosenheim', 'Garagenzeile', true, '900', true],
        ['300', 'Lager Bruckmühl', '83052 Bruckmühl', 'Lager, Werkstatt (ohne festen Ort für Regie)', false, null, false],
    ];

    /** personnel number, cost center, role per site */
    private const SITE_ROLES = [
        ['1017', '25050', 'site_manager'], ['1017', '25062', 'site_manager'], ['1017', '25075', 'site_manager'],
        ['1017', '24031', 'site_manager'], ['1017', '300', 'site_manager'],
        ['1002', '25050', 'site_foreman'], ['1002', '25062', 'site_foreman'], ['1002', '24031', 'site_foreman'],
        ['1012', '25075', 'site_foreman'],
        ['1003', '25050', 'foreman'],
    ];

    /** Salaried (TempoVibe gruppe angestellt): 8 h Mon-Thu, 6 h Fri, 38 h a week; others 8.5 / 7 */
    private const SALARIED = ['1002', '1017', '1019', '1020', '1021', '1022', '1023'];

    public function __construct(private Connection $connection, #[Autowire('%kernel.environment%')] private string $environment)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        if ($this->environment === 'prod') {
            $io->error('Testdaten gibt es nur in dev und test, nicht in prod.');

            return Command::FAILURE;
        }

        $persons = $this->connection->fetchAllKeyValue('SELECT personnel_number, id FROM tempo.person WHERE personnel_number IS NOT NULL');
        if ($persons === []) {
            $io->error('Keine Testuser gefunden. Zuerst: bin/console tempo:dev:seed-test-users');

            return Command::FAILURE;
        }

        $this->connection->transactional(function () use ($persons): void {
            $sites = [];
            foreach (self::SITES as [$costCenter, $street, $city, $description, $locationCheck, $plannedHours, $archived]) {
                $id = $this->connection->fetchOne(
                    <<<'SQL'
                        INSERT INTO tempo.site (cost_center, street, postal_code_city, description, location_check, planned_hours, archived_at)
                        VALUES (:cc, :street, :city, :description, :check, :hours, CASE WHEN :archived THEN now() - interval '60 days' END)
                        ON CONFLICT (cost_center) DO UPDATE SET street = EXCLUDED.street, postal_code_city = EXCLUDED.postal_code_city,
                          description = EXCLUDED.description, location_check = EXCLUDED.location_check, planned_hours = EXCLUDED.planned_hours,
                          archived_at = CASE WHEN :archived THEN coalesce(tempo.site.archived_at, EXCLUDED.archived_at) END
                        RETURNING id
                        SQL,
                    ['cc' => $costCenter, 'street' => $street, 'city' => $city, 'description' => $description,
                        'check' => $locationCheck ? 'true' : 'false', 'hours' => $plannedHours, 'archived' => $archived ? 'true' : 'false'],
                );
                \assert(\is_string($id));
                $sites[$costCenter] = $id;
            }

            $this->connection->executeStatement('DELETE FROM tempo.person_site_role WHERE site_id IN (:ids)', ['ids' => array_values($sites)], ['ids' => ArrayParameterType::STRING]);
            foreach (self::SITE_ROLES as [$number, $costCenter, $role]) {
                if (isset($persons[$number], $sites[$costCenter])) {
                    $this->connection->insert('tempo.person_site_role', ['person_id' => $persons[$number], 'site_id' => $sites[$costCenter], 'role' => $role, 'valid_from' => self::SINCE]);
                }
            }

            foreach ($persons as $number => $personId) {
                $salaried = \in_array((string) $number, self::SALARIED, true);
                $this->connection->executeStatement(
                    <<<'SQL'
                        INSERT INTO tempo.person_working_time (person_id, valid_from, target_mon_thu, target_fri, weekly_hours)
                        VALUES (:id, :since, :monThu, :fri, :weekly)
                        ON CONFLICT (person_id, valid_from) DO UPDATE SET target_mon_thu = EXCLUDED.target_mon_thu,
                          target_fri = EXCLUDED.target_fri, weekly_hours = EXCLUDED.weekly_hours
                        SQL,
                    ['id' => $personId, 'since' => self::SINCE, 'monThu' => $salaried ? '8.00' : '8.50', 'fri' => $salaried ? '6.00' : '7.00', 'weekly' => $salaried ? '38.00' : null],
                );
                $this->connection->executeStatement(
                    'INSERT INTO tempo.person_vacation_entitlement (person_id, valid_from, days_per_year) VALUES (:id, :since, 30)
                     ON CONFLICT (person_id, valid_from) DO UPDATE SET days_per_year = EXCLUDED.days_per_year',
                    ['id' => $personId, 'since' => self::SINCE],
                );
            }
        });

        $io->table(['Kostenstelle', 'Ort', 'Maßnahme', 'Archiviert'], array_map(static fn (array $s): array => [$s[0], $s[1].', '.$s[2], $s[3], $s[6] ? 'ja' : ''], self::SITES));
        $io->success(\sprintf('%d Baustellen, %d Rollen je Baustelle, Arbeitszeit und Urlaub für %d Personen.', \count(self::SITES), \count(self::SITE_ROLES), \count($persons)));

        return Command::SUCCESS;
    }
}
