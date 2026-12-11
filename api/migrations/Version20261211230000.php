<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Rights per role in the database (docs/rights.md): who has which permission, editable in the office
 * (admin, tempo-6di.4). Which permissions exist and which operation needs which stays in the code
 * (App\Authorization\Domain\Permission, ActionPermissions).
 *
 * One row per role and permission; "none" instead of a missing row, so changing a right is an UPDATE
 * (the app has no DELETE). Start values: TempoVibe rechte.ts with "Büro" split by proposal A (confirmed 11.12.2026),
 * the same as App\Authorization\Domain\DefaultRights (checked by a test).
 */
final class Version20261211230000 extends AbstractMigration
{
    /** @var array<string, array<string, string>> permission => role => scope (only granted ones) */
    private const START = [
        'office.use' => ['management' => 'all', 'admin' => 'all', 'payroll' => 'all', 'commercial_management' => 'all', 'accounting' => 'all', 'billing' => 'all', 'work_preparation' => 'all', 'senior_site_manager' => 'all', 'purchasing' => 'all', 'site_manager' => 'all', 'site_foreman' => 'all'],
        'app.worker' => ['payroll' => 'all', 'commercial_management' => 'all', 'accounting' => 'all', 'billing' => 'all', 'work_preparation' => 'all', 'senior_site_manager' => 'all', 'purchasing' => 'all', 'site_manager' => 'all', 'site_foreman' => 'all', 'foreman' => 'all', 'skilled_worker' => 'all', 'helper' => 'all', 'subcontractor_worker' => 'all'],
        'app.site_foreman' => ['site_foreman' => 'all'],
        'app.site_manager' => ['site_manager' => 'all'],
        'app.subcontractor' => ['subcontractor_worker' => 'all'],
        'office.management' => ['management' => 'all'],
        'office.admin' => ['admin' => 'all'],
        'office.site_foreman' => ['site_foreman' => 'all'],
        'office.site_manager' => ['site_manager' => 'all'],
        'office.senior_site_manager' => ['senior_site_manager' => 'all'],
        'payroll.hours' => ['management' => 'all', 'payroll' => 'all', 'commercial_management' => 'all'],
        'staff.manage' => ['management' => 'all', 'payroll' => 'all', 'commercial_management' => 'all'],
        'staff.sick_note_day_one' => ['management' => 'all', 'admin' => 'all', 'senior_site_manager' => 'all'],
        'sites.manage' => ['management' => 'all', 'payroll' => 'all', 'commercial_management' => 'all', 'accounting' => 'all', 'billing' => 'all', 'work_preparation' => 'all', 'senior_site_manager' => 'all', 'purchasing' => 'all'],
        'costs.view' => ['management' => 'all', 'payroll' => 'all', 'commercial_management' => 'all', 'accounting' => 'all', 'billing' => 'all', 'work_preparation' => 'all', 'senior_site_manager' => 'all', 'purchasing' => 'all', 'site_manager' => 'own_sites'],
        'costs.supplements' => ['management' => 'all', 'site_manager' => 'all'],
        'costs.book' => ['management' => 'all', 'payroll' => 'all', 'commercial_management' => 'all', 'accounting' => 'all', 'billing' => 'all', 'work_preparation' => 'all', 'purchasing' => 'all'],
        'costs.budget' => ['management' => 'all', 'payroll' => 'all', 'commercial_management' => 'all', 'accounting' => 'all', 'billing' => 'all', 'work_preparation' => 'all', 'senior_site_manager' => 'all'],
        'scheduling.view' => ['management' => 'all', 'payroll' => 'all', 'commercial_management' => 'all', 'accounting' => 'all', 'billing' => 'all', 'work_preparation' => 'all', 'senior_site_manager' => 'all', 'purchasing' => 'all', 'site_manager' => 'all'],
        'scheduling.assign' => ['management' => 'all', 'senior_site_manager' => 'all', 'site_manager' => 'own_sites'],
        'subcontractors.view' => ['management' => 'all', 'payroll' => 'all', 'commercial_management' => 'all', 'accounting' => 'all', 'billing' => 'all', 'work_preparation' => 'all', 'senior_site_manager' => 'all', 'purchasing' => 'all'],
        'subcontractors.edit' => ['management' => 'all', 'purchasing' => 'all'],
        'subcontractors.rates' => ['management' => 'all', 'purchasing' => 'all'],
        'reports.site' => ['management' => 'all', 'payroll' => 'all', 'commercial_management' => 'all', 'accounting' => 'all', 'billing' => 'all', 'work_preparation' => 'all', 'senior_site_manager' => 'all', 'purchasing' => 'all', 'site_manager' => 'all', 'site_foreman' => 'all'],
        'reports.person' => ['management' => 'all', 'payroll' => 'all', 'commercial_management' => 'all', 'senior_site_manager' => 'all'],
        'reports.subcontractors' => ['management' => 'all', 'payroll' => 'all', 'commercial_management' => 'all', 'accounting' => 'all', 'billing' => 'all', 'work_preparation' => 'all', 'purchasing' => 'all'],
        'reports.person_link' => ['management' => 'all', 'payroll' => 'all', 'commercial_management' => 'all', 'senior_site_manager' => 'all'],
    ];

    public function getDescription(): string
    {
        return 'Authorization: role_permission (rights per role, editable)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE tempo.role_permission (
              role        text NOT NULL REFERENCES tempo.role(key),
              permission  text NOT NULL,
              scope       text NOT NULL DEFAULT 'none' CHECK (scope IN ('all', 'own_sites', 'self', 'none')),
              changed_at  timestamptz(0) NOT NULL DEFAULT now(),
              PRIMARY KEY (role, permission)
            )
            SQL);
        $this->addSql("COMMENT ON TABLE tempo.role_permission IS 'Rights per role (docs/rights.md). Permissions are defined in the code; none = not allowed. Who changed what: audit.entry'");

        foreach (self::START as $permission => $granted) {
            $this->addSql(
                "INSERT INTO tempo.role_permission (role, permission, scope) SELECT key, :permission, 'none' FROM tempo.role",
                ['permission' => $permission],
            );
            foreach ($granted as $role => $scope) {
                $this->addSql(
                    'UPDATE tempo.role_permission SET scope = :scope WHERE role = :role AND permission = :permission',
                    ['scope' => $scope, 'role' => $role, 'permission' => $permission],
                );
            }
        }

        // Technical change (the admin sees it in the audit log), key: role; changed_at alone is not logged
        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.role_permission FOR EACH ROW EXECUTE FUNCTION audit.record('technical', 'role', 'changed_at')");

        // Everyone signed in reads (menus); only the admin changes, and only by UPDATE
        $this->addSql('ALTER TABLE tempo.role_permission ENABLE ROW LEVEL SECURITY');
        $this->addSql('CREATE POLICY role_permission_read ON tempo.role_permission FOR SELECT TO tempo_app USING (true)');
        $this->addSql("CREATE POLICY role_permission_change ON tempo.role_permission FOR UPDATE TO tempo_app USING (tempo.has_role('admin')) WITH CHECK (tempo.has_role('admin'))");
        $this->addSql('REVOKE INSERT ON tempo.role_permission FROM tempo_app');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE tempo.role_permission');
    }
}
