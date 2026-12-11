<?php

declare(strict_types=1);

namespace App\Staff\Application;

use App\Access\Application\Admin\AdminRejected;
use App\Access\Application\UnitOfWork;
use App\Access\Domain\Account;
use App\Access\Domain\AccountRepository;
use App\Access\Domain\Language;
use App\Access\Domain\Username;
use App\Staff\Domain\EmploymentType;
use App\Staff\Domain\VacationEntitlement;
use App\Staff\Domain\WorkingTime;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Staff master data (TempoVibe PcMitarbeiter; store: personAnlegen, personAendern): the personnel number is given by
 * the system and is the username. Group and working time change at the earliest from the next month; contact,
 * children and vacation at once. Letter and lock: UserAdministration (same rules as for the admin).
 */
final readonly class StaffAdministration
{
    public function __construct(
        private StaffDirectory $staff,
        private AccountRepository $accounts,
        private UnitOfWork $unitOfWork,
        private ClockInterface $clock,
    ) {
    }

    public function create(NewEmployee $employee, string $by): StaffMember
    {
        if (!$this->staff->isAssignableRole($employee->role) || \in_array($employee->role, ['admin', 'management'], true)) {
            throw AdminRejected::unknownRole();
        }
        $email = self::email($employee->email);
        if ($email !== null && $this->staff->emailTaken($email)) {
            throw AdminRejected::emailTaken();
        }
        $workingTime = self::workingTime($employee->employmentType, null);
        $id = Uuid::v4()->toRfc4122();
        $this->staff->transactional(function () use ($id, $employee, $workingTime, $email, $by): void {
            $number = $this->staff->nextPersonnelNumber();
            $this->staff->create($id, $number, $employee, $workingTime, VacationEntitlement::DEFAULT, $by);
            $this->accounts->add(Account::prepare($id, Username::fromString($number), Language::German, $this->clock->now(), $email));
            $this->unitOfWork->commit();
        });

        return $this->find($id);
    }

    public function change(string $personId, EmployeeChanges $changes, string $by): StaffMember
    {
        $this->find($personId);
        try {
            VacationEntitlement::assertValid($changes->vacationDaysPerYear);
        } catch (\InvalidArgumentException $e) {
            throw AdminRejected::invalid($e->getMessage());
        }
        $email = self::email($changes->email);
        if ($email !== null && $this->staff->emailTaken($email, $personId)) {
            throw AdminRejected::emailTaken();
        }
        $this->staff->transactional(function () use ($personId, $changes, $email, $by): void {
            $this->staff->change($personId, $changes, $by);
            $this->accounts->findByPersonId($personId)?->changeEmail($email, $this->clock->now());
            $this->unitOfWork->commit();
        });

        return $this->find($personId);
    }

    public function changeWorkingTime(string $personId, \DateTimeImmutable $validFrom, EmploymentType $type, ?float $weeklyHours, string $by): StaffMember
    {
        $this->find($personId);
        $today = $this->clock->now()->setTimezone(new \DateTimeZone('Europe/Berlin'));
        if ($validFrom < WorkingTime::earliestChange($today)) {
            throw AdminRejected::invalid('working_time_too_early');
        }
        $this->staff->setWorkingTime($personId, $validFrom, self::workingTime($type, $weeklyHours), $by);

        return $this->find($personId);
    }

    public function setSickNoteDayOne(string $personId, bool $required): StaffMember
    {
        $this->find($personId);
        $this->staff->setSickNoteDayOne($personId, $required);

        return $this->find($personId);
    }

    public function find(string $personId): StaffMember
    {
        return $this->staff->find($personId) ?? throw AdminRejected::notFound();
    }

    private static function workingTime(EmploymentType $type, ?float $weeklyHours): WorkingTime
    {
        try {
            return WorkingTime::of($type, $weeklyHours);
        } catch (\InvalidArgumentException $e) {
            throw AdminRejected::invalid($e->getMessage());
        }
    }

    private static function email(?string $email): ?string
    {
        $email = $email !== null ? strtolower(trim($email)) : '';

        return $email === '' ? null : $email;
    }
}
