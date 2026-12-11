<?php

declare(strict_types=1);

namespace App\Access\Application\Admin;

use App\Access\Application\IssueLetterHandler;
use App\Access\Application\IssuedLetter;
use App\Access\Application\SignInLog;
use App\Access\Application\UnitOfWork;
use App\Access\Domain\Account;
use App\Access\Domain\AccountRepository;
use App\Access\Domain\AccountStatus;
use App\Access\Domain\DeviceRepository;
use App\Access\Domain\Language;
use App\Access\Domain\OfficeSessionRepository;
use App\Access\Domain\RecoveryCodeRepository;
use App\Access\Domain\SecondFactorRepository;
use App\Access\Domain\Username;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * "Benutzer und Rollen" (TempoVibe PcAdmin; store: benutzerRolle, zugangSetzen, personAnlegen): create a user, change
 * the company-wide role, lock and unlock the access, issue a new letter, reset the second factor (tempo-84h).
 * Every change is in the audit log through the triggers of the tables.
 */
final readonly class UserAdministration
{
    public function __construct(
        private UserDirectory $directory,
        private AccountRepository $accounts,
        private DeviceRepository $devices,
        private OfficeSessionRepository $officeSessions,
        private SecondFactorRepository $secondFactors,
        private RecoveryCodeRepository $recoveryCodes,
        private IssueLetterHandler $letters,
        private SignInLog $signIns,
        private UnitOfWork $unitOfWork,
        private ClockInterface $clock,
    ) {
    }

    public function create(NewUser $user, string $adminId): UserSummary
    {
        if (!$this->directory->isAssignableRole($user->role)) {
            throw AdminRejected::unknownRole();
        }
        if ($this->directory->personnelNumberTaken($user->personnelNumber)) {
            throw AdminRejected::personnelNumberTaken();
        }
        $email = $user->email !== null ? strtolower(trim($user->email)) : null;
        if ($email !== null && $this->directory->emailTaken($email)) {
            throw AdminRejected::emailTaken();
        }

        $id = Uuid::v4()->toRfc4122();
        $this->directory->createPerson($id, new NewUser($user->personnelNumber, $user->firstName, $user->lastName, $email, $user->role, $user->employmentType), $adminId);
        $this->accounts->add(Account::invite($id, Username::fromString($user->personnelNumber), Language::fromCodeOrDefault('de'), $this->clock->now(), $email));
        $this->unitOfWork->commit();

        return $this->find($id);
    }

    public function changeRole(string $personId, string $role, string $adminId): UserSummary
    {
        $user = $this->find($personId);
        if (!$this->directory->isAssignableRole($role)) {
            throw AdminRejected::unknownRole();
        }
        if ($personId === $adminId && $user->role === 'admin' && $role !== 'admin') {
            throw AdminRejected::ownAccount();
        }
        if ($user->role !== $role) {
            $this->directory->setRole($personId, $role, $adminId);
        }

        return $this->find($personId);
    }

    /** Locks the access: no sign-in any more, the phone and all office sessions are signed out at once. */
    public function lock(string $personId, string $adminId): UserSummary
    {
        if ($personId === $adminId) {
            throw AdminRejected::ownAccount();
        }
        $account = $this->account($personId);
        $now = $this->clock->now();
        $account->lock($now);
        $this->devices->findActiveForPerson($personId)?->signOut($now, $adminId);
        $this->revokeOfficeSessions($personId, $now);
        $this->unitOfWork->commit();

        return $this->find($personId);
    }

    public function unlock(string $personId): UserSummary
    {
        $this->account($personId)->unlock($this->clock->now());
        $this->unitOfWork->commit();

        return $this->find($personId);
    }

    /**
     * New letter with a one-time password (forgotten password, new phone); the old password stops working. A phone
     * that is signed in stays signed in (a lost phone: lock the access).
     */
    public function issueLetter(string $personId, string $adminId): IssuedLetter
    {
        $account = $this->account($personId);
        if ($account->status() === AccountStatus::Locked) {
            throw AdminRejected::accountLocked();
        }

        return $this->letters->handle($account->username()->value, $adminId);
    }

    /**
     * Second factor lost (new phone without the authenticator app): removes the app and the recovery codes and ends
     * the office sessions. At the next office sign-in the person sets up the app again (QR code). The phone stays.
     */
    public function resetSecondFactor(string $personId): UserSummary
    {
        $this->account($personId);
        $now = $this->clock->now();
        $this->secondFactors->findConfirmedTotp($personId)?->remove($now);
        foreach ($this->secondFactors->findUnconfirmed($personId) as $factor) {
            $factor->remove($now);
        }
        foreach ($this->recoveryCodes->findOpen($personId) as $code) {
            $code->revoke($now);
        }
        $this->revokeOfficeSessions($personId, $now);
        $this->unitOfWork->commit();

        return $this->find($personId);
    }

    public function find(string $personId): UserSummary
    {
        return $this->directory->find($personId) ?? throw AdminRejected::notFound();
    }

    private function account(string $personId): Account
    {
        $this->find($personId);

        return $this->accounts->findByPersonId($personId) ?? throw AdminRejected::notFound();
    }

    private function revokeOfficeSessions(string $personId, \DateTimeImmutable $now): void
    {
        foreach ($this->officeSessions->findOpenForPerson($personId) as $session) {
            $session->revoke($now);
            $this->signIns->record($personId, SignInLog::OFFICE, SignInLog::SESSION_ENDED, ['reason' => 'revoked', 'session' => $session->id()]);
        }
    }
}
