<?php

declare(strict_types=1);

namespace App\Access\Infrastructure\Console;

use App\Access\Domain\PasswordHasher;
use App\Access\Domain\SecretBox;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Local test users for every role, from the invented persons in TempoVibe src/domain/seed.ts (same personnel numbers).
 * Every account is active with the password "baumann1" and needs no first password change, so testing is quick.
 * Idempotent: running it again resets names, roles, password, lock and open letters of these persons.
 *
 * Office roles get a confirmed second factor with the fixed dev key DEV_TOTP_SECRET, so the office sign-in works
 * without setting up an app: current code with bin/console tempo:dev:totp-code (or the key in any authenticator app).
 *
 * Development only: refused in prod. The go-live path is create-person + issue-letter (one-time password, then own password).
 */
#[AsCommand(name: 'tempo:dev:seed-test-users', description: 'Create or reset the local test users for all roles (dev only, password baumann1)')]
final readonly class SeedTestUsersCommand
{
    public const PASSWORD = 'baumann1';
    /** Fixed TOTP key of the test users (dev only, docs: README) */
    public const DEV_TOTP_SECRET = 'JBSWY3DPEHPK3PXP';
    /** Roles without office (field workers, docs/rights.md) */
    private const FIELD_ROLES = ['skilled_worker', 'helper', 'foreman', 'subcontractor_worker'];
    private const ROLE_SINCE = '2019-04-01';

    /**
     * personnel number, first name, last name, role, employment, account status (null = no account, no phone), under 18
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string, 4: string, 5: ?string, 6?: bool}>
     */
    private const PERSONS = [
        ['1001', 'Stefan', 'Brandl', 'skilled_worker', 'wage_earner', 'active'],
        ['1002', 'Martin', 'Keller', 'site_foreman', 'salaried', 'active'],
        ['1003', 'Markus', 'Kern', 'foreman', 'wage_earner', 'active'],
        ['1004', 'Andrzej', 'Nowak', 'skilled_worker', 'wage_earner', 'active'],
        ['1005', 'Tomislav', 'Marić', 'skilled_worker', 'wage_earner', 'active'],
        ['1006', 'Peter', 'Huber', 'skilled_worker', 'wage_earner', 'active'],
        ['1007', 'Ali', 'Yılmaz', 'skilled_worker', 'wage_earner', 'active'],
        ['1008', 'Florin', 'Popescu', 'helper', 'wage_earner', null],
        ['1009', 'Jonas', 'Wimmer', 'skilled_worker', 'wage_earner', 'locked'],
        ['1010', 'Kemal', 'Aydın', 'skilled_worker', 'wage_earner', 'active'],
        ['1011', 'Lukas', 'Berger', 'skilled_worker', 'wage_earner', 'active'],
        ['1012', 'Thomas', 'Rieger', 'site_foreman', 'wage_earner', 'active'],
        ['1013', 'Burak', 'Demir', 'skilled_worker', 'wage_earner', 'active'],
        ['1014', 'Sven', 'Hofmann', 'skilled_worker', 'wage_earner', 'active'],
        ['1015', 'Marco', 'Lehner', 'skilled_worker', 'wage_earner', 'active'],
        ['1016', 'Dragan', 'Petrović', 'skilled_worker', 'wage_earner', 'active'],
        ['1017', 'Willibald', 'Bürger', 'site_manager', 'salaried', 'active'],
        ['1018', 'Tobias', 'Lechner', 'helper', 'apprentice', 'active', true],
        ['1019', 'Anna', 'Weber', 'payroll', 'salaried', 'active'],
        ['1020', 'Stefanie', 'Gruber', 'senior_site_manager', 'salaried', 'active'],
        ['1021', 'Sabine', 'Roth', 'purchasing', 'salaried', 'active'],
        ['1022', 'Geschäftsleitung', '', 'management', 'salaried', 'active'],
        ['1023', 'Thomas', 'Brunner', 'admin', 'salaried', 'active'],
    ];

    public function __construct(
        private Connection $connection,
        private PasswordHasher $hasher,
        private SecretBox $box,
        #[Autowire('%kernel.environment%')] private string $environment,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Also delete all other persons with their accounts, devices, letters and office sessions')] bool $purgeOthers = false,
    ): int {
        if ($this->environment === 'prod') {
            $io->error('Testuser gibt es nur in dev und test, nicht in prod.');

            return Command::FAILURE;
        }

        $hash = $this->hasher->hash(self::PASSWORD);
        $purged = 0;
        $this->connection->transactional(function () use ($hash, $purgeOthers, &$purged): void {
            if ($purgeOthers) {
                $purged = $this->purgeOthers();
            }
            foreach (self::PERSONS as $person) {
                $this->upsert($person, $hash);
            }
        });

        if ($purged > 0) {
            $io->note(\sprintf('%d andere Person(en) gelöscht.', $purged));
        }
        $io->table(
            ['Personalnummer', 'Name', 'Rolle', 'Zugang'],
            array_map(static fn (array $p): array => [$p[0], trim($p[1].' '.$p[2]), $p[3], $p[5] ?? 'ohne Handy'], self::PERSONS),
        );
        $io->success(\sprintf('%d Testuser angelegt. Anmeldung mit Personalnummer (Office: E-Mail) und Passwort "%s".', \count(self::PERSONS), self::PASSWORD));
        $io->text(\sprintf('Office, 2. Faktor: Schlüssel %s, aktueller Code mit bin/console tempo:dev:totp-code', self::DEV_TOTP_SECRET));
        $io->text('Baustellen und Arbeitszeiten dazu: bin/console tempo:dev:seed-master-data');

        return Command::SUCCESS;
    }

    /** @param array{0: string, 1: string, 2: string, 3: string, 4: string, 5: ?string, 6?: bool} $person */
    private function upsert(array $person, string $hash): void
    {
        [$number, $firstName, $lastName, $role, $employment, $status] = $person;

        $id = $this->connection->fetchOne(
            <<<'SQL'
                INSERT INTO tempo.person (personnel_number, first_name, last_name, employment_type, entry_date, under_18, uses_app)
                VALUES (:number, :first, :last, :employment, :since, :under18, :usesApp)
                ON CONFLICT (personnel_number) DO UPDATE SET
                  first_name = EXCLUDED.first_name, last_name = EXCLUDED.last_name,
                  employment_type = EXCLUDED.employment_type, under_18 = EXCLUDED.under_18,
                  uses_app = EXCLUDED.uses_app, exit_date = NULL, locked_at = NULL
                RETURNING id
                SQL,
            [
                'number' => $number, 'first' => $firstName, 'last' => $lastName, 'employment' => $employment,
                'since' => self::ROLE_SINCE, 'under18' => ($person[6] ?? false) ? 'true' : 'false',
                'usesApp' => $status !== null ? 'true' : 'false',
            ],
        );
        \assert(\is_string($id));

        $this->connection->executeStatement('DELETE FROM tempo.person_role WHERE person_id = :id', ['id' => $id]);
        $this->connection->insert('tempo.person_role', ['person_id' => $id, 'role' => $role, 'valid_from' => self::ROLE_SINCE]);
        $this->connection->executeStatement(
            'UPDATE tempo.invitation SET revoked_at = now() WHERE person_id = :id AND used_at IS NULL AND revoked_at IS NULL',
            ['id' => $id],
        );

        if ($status === null) {
            // No phone: hours are recorded by the site foreman (PIN login is not built yet)
            $this->connection->executeStatement("UPDATE tempo.device SET status = 'signed_out', signed_out_at = now() WHERE person_id = :id AND status = 'active'", ['id' => $id]);
            $this->connection->executeStatement('DELETE FROM tempo.account WHERE person_id = :id', ['id' => $id]);

            return;
        }

        $this->connection->executeStatement(
            <<<'SQL'
                INSERT INTO tempo.account (person_id, username, status, email, password_hash, registered_at, updated_at)
                VALUES (:id, :number, :status, :email, :hash, now(), now())
                ON CONFLICT (person_id) DO UPDATE SET
                  username = EXCLUDED.username, status = EXCLUDED.status, email = EXCLUDED.email, language = 'de',
                  password_hash = EXCLUDED.password_hash, failed_attempts = 0, locked_until = NULL,
                  registered_at = COALESCE(tempo.account.registered_at, EXCLUDED.registered_at), updated_at = now()
                SQL,
            ['id' => $id, 'number' => $number, 'status' => $status, 'email' => self::email($firstName, $lastName), 'hash' => $hash],
        );

        $this->connection->executeStatement('DELETE FROM tempo.recovery_code WHERE person_id = :id', ['id' => $id]);
        $this->connection->executeStatement('DELETE FROM tempo.second_factor WHERE person_id = :id', ['id' => $id]);
        if (!\in_array($role, self::FIELD_ROLES, true)) {
            $this->connection->executeStatement(
                "INSERT INTO tempo.second_factor (id, person_id, kind, totp_secret, label, confirmed_at) VALUES (gen_random_uuid(), :id, 'totp', :secret, 'Testuser (dev)', now())",
                ['id' => $id, 'secret' => $this->box->seal(self::DEV_TOTP_SECRET)],
                ['secret' => ParameterType::BINARY],
            );
        }
    }

    /** E-mail as in seed.ts (first.last@k-baumann.example), umlauts transliterated; for the coming office login by e-mail. */
    private static function email(string $firstName, string $lastName): string
    {
        if ($lastName === '') {
            return 'gl@k-baumann.example';
        }
        $local = static fn (string $name): string => (string) preg_replace('/[^a-z]/', '', strtolower(strtr($name, [
            'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue', 'ß' => 'ss',
            'ć' => 'c', 'č' => 'c', 'ı' => 'i', 'İ' => 'i', 'š' => 's', 'ž' => 'z', 'ğ' => 'g', 'ş' => 's',
        ])));

        return $local($firstName).'.'.$local($lastName).'@k-baumann.example';
    }

    /** Deletes every person that is not a test user, children first. Returns the number of persons deleted. */
    private function purgeOthers(): int
    {
        $numbers = array_column(self::PERSONS, 0);
        $others = 'SELECT id FROM tempo.person WHERE personnel_number IS NULL OR personnel_number NOT IN (:numbers)';
        $params = ['numbers' => $numbers];
        $types = ['numbers' => ArrayParameterType::STRING];

        foreach (['office_session', 'device', 'invitation', 'account', 'person_role', 'second_factor', 'recovery_code', 'person_site_role', 'person_working_time', 'person_vacation_entitlement'] as $table) {
            $this->connection->executeStatement("DELETE FROM tempo.$table WHERE person_id IN ($others)", $params, $types);
        }
        // References between persons (supervisor, created_by, granted_by, ...) of the persons to delete
        $this->connection->executeStatement("UPDATE tempo.person SET supervisor_id = NULL, created_by = NULL WHERE supervisor_id IN ($others) OR created_by IN ($others)", $params, $types);
        $this->connection->executeStatement("UPDATE tempo.person_role SET granted_by = NULL WHERE granted_by IN ($others)", $params, $types);
        $this->connection->executeStatement("UPDATE tempo.invitation SET issued_by = NULL WHERE issued_by IN ($others)", $params, $types);
        $this->connection->executeStatement("UPDATE tempo.device SET signed_out_by = NULL WHERE signed_out_by IN ($others)", $params, $types);
        $this->connection->executeStatement("UPDATE tempo.site SET created_by = NULL WHERE created_by IN ($others)", $params, $types);
        $this->connection->executeStatement("UPDATE tempo.site SET archived_by = NULL WHERE archived_by IN ($others)", $params, $types);
        $this->connection->executeStatement("UPDATE tempo.person_site_role SET granted_by = NULL WHERE granted_by IN ($others)", $params, $types);
        $this->connection->executeStatement("UPDATE tempo.person_working_time SET changed_by = NULL WHERE changed_by IN ($others)", $params, $types);
        $this->connection->executeStatement("UPDATE tempo.person_vacation_entitlement SET changed_by = NULL WHERE changed_by IN ($others)", $params, $types);
        $this->connection->executeStatement("DELETE FROM tempo.stand_in WHERE enabled_by IN ($others) OR standing_in_person_id IN ($others)", $params, $types);

        return (int) $this->connection->executeStatement("DELETE FROM tempo.person WHERE id IN ($others)", $params, $types);
    }
}
