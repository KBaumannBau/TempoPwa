<?php

declare(strict_types=1);

namespace App\Staff\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Access\Api\Resource\IssuedLetterView;
use App\Staff\Api\State\ChangeEmployeeProcessor;
use App\Staff\Api\State\ChangeWorkingTimeProcessor;
use App\Staff\Api\State\CreateEmployeeProcessor;
use App\Staff\Api\State\LockEmployeeProcessor;
use App\Staff\Api\State\SickNoteDayOneProcessor;
use App\Staff\Api\State\StaffLetterProcessor;
use App\Staff\Api\State\StaffProvider;
use App\Staff\Application\StaffMember;

/**
 * Staff master data in the office (TempoVibe /pc/mitarbeiter, PcMitarbeiter): right staff.manage (payroll,
 * commercial management, management). The personnel number is given by the system and is the username.
 */
#[ApiResource(
    shortName: 'StaffMember',
    operations: [
        new GetCollection(
            uriTemplate: '/office/staff',
            paginationEnabled: false,
            security: "is_granted('staff.manage')",
            provider: StaffProvider::class,
            openapi: new Operation(tags: ['Office Staff'], summary: 'Employees (own staff without management and admin)'),
        ),
        new Get(
            uriTemplate: '/office/staff/{id}',
            security: "is_granted('staff.manage')",
            provider: StaffProvider::class,
            openapi: new Operation(tags: ['Office Staff'], summary: 'One employee'),
        ),
        new Post(
            uriTemplate: '/office/staff',
            input: NewEmployeeRequest::class,
            security: "is_granted('action:createPerson') and is_granted('staff.manage')",
            processor: CreateEmployeeProcessor::class,
            openapi: new Operation(
                tags: ['Office Staff'],
                summary: 'Create an employee: next personnel number, role, tariff working time, 30 vacation days, no app access yet',
                description: 'Next: `POST /api/office/staff/{id}/letter`. 409 `email_taken`, 422 `unknown_role`.',
                responses: [409 => new Response('email_taken'), 422 => new Response('unknown_role or invalid input')],
            ),
        ),
        new Post(
            uriTemplate: '/office/staff/{id}',
            status: 200,
            input: EmployeeChangesRequest::class,
            read: false,
            security: "is_granted('action:changePerson')",
            processor: ChangeEmployeeProcessor::class,
            openapi: new Operation(
                tags: ['Office Staff'],
                summary: 'Change what applies at once: contact, e-mail, exit, under 18, single parent, uses the app, vacation days, children',
                description: '422 `vacation_out_of_range` (20–40), `child_birth_month_invalid` (MM/YYYY); 409 `email_taken`.',
                responses: [404 => new Response('user_not_found'), 409 => new Response('email_taken'), 422 => new Response('Business rule or invalid input')],
            ),
        ),
        new Post(
            uriTemplate: '/office/staff/{id}/working-time',
            status: 200,
            input: WorkingTimeRequest::class,
            read: false,
            security: "is_granted('action:changePerson')",
            processor: ChangeWorkingTimeProcessor::class,
            openapi: new Operation(
                tags: ['Office Staff'],
                summary: 'Change group and working time from a date (at the earliest the 1st of the next month)',
                description: 'Without weeklyHours by tariff (BRTV: Mon–Thu 8.5 h, Fri 7 h); salaried default 38 h. 422 `working_time_too_early`, `weekly_hours_out_of_range` (1–48).',
                responses: [404 => new Response('user_not_found'), 422 => new Response('Business rule or invalid input')],
            ),
        ),
        new Post(
            uriTemplate: '/office/staff/{id}/sick-note-day-one',
            status: 200,
            input: SickNoteDayOneRequest::class,
            read: false,
            security: "is_granted('action:changeSickNoteDayOne')",
            processor: SickNoteDayOneProcessor::class,
            openapi: new Operation(tags: ['Office Staff'], summary: 'Require a sick note from the first day (only senior site management, management, admin)', responses: [404 => new Response('user_not_found')]),
        ),
        new Post(
            uriTemplate: '/office/staff/{id}/letter',
            status: 200,
            input: false,
            output: IssuedLetterView::class,
            read: false,
            security: "is_granted('action:issueLetter') and is_granted('staff.manage')",
            processor: StaffLetterProcessor::class,
            openapi: new Operation(
                tags: ['Office Staff'],
                summary: 'Registration letter with a one-time password (14 days); a new letter makes the old one and the password invalid',
                responses: [404 => new Response('user_not_found'), 409 => new Response('account_locked')],
            ),
        ),
        new Post(
            uriTemplate: '/office/staff/{id}/lock',
            status: 200,
            input: false,
            read: false,
            security: "is_granted('action:setAccess') and is_granted('staff.manage')",
            processor: LockEmployeeProcessor::class,
            openapi: new Operation(tags: ['Office Staff'], summary: 'Lock the access: signed out on all phones at once', responses: [404 => new Response('user_not_found'), 409 => new Response('own_account')]),
        ),
    ],
    formats: ['json' => ['application/json']],
)]
final readonly class StaffMemberView
{
    /**
     * @param list<WorkingTimeView> $plannedWorkingTimes
     * @param list<string>          $children
     */
    public function __construct(
        #[ApiProperty(identifier: true, required: true)]
        public string $id,
        #[ApiProperty(required: true, description: 'Personnel number, also the username')]
        public ?string $personnelNumber,
        #[ApiProperty(required: true)]
        public string $firstName,
        #[ApiProperty(required: true)]
        public string $lastName,
        #[ApiProperty(required: true, description: 'Company-wide role (tempo.role key)')]
        public ?string $role,
        #[ApiProperty(required: true, description: 'Group today', openapiContext: ['enum' => ['wage_earner', 'salaried', 'apprentice']])]
        public string $employmentType,
        #[ApiProperty(required: true, description: 'Y-m-d')]
        public ?string $entryDate,
        #[ApiProperty(required: true, description: 'Y-m-d')]
        public ?string $exitDate,
        #[ApiProperty(required: true)]
        public bool $under18,
        #[ApiProperty(required: true)]
        public bool $singleParent,
        #[ApiProperty(required: true, description: 'false = the site foreman records the hours, confirmed with a PIN')]
        public bool $usesApp,
        #[ApiProperty(required: true)]
        public bool $sickNoteDayOne,
        #[ApiProperty(required: true, description: 'Phone number, only for contact')]
        public ?string $contactPhone,
        #[ApiProperty(required: true, description: 'E-mail, also for the office sign-in')]
        public ?string $email,
        #[ApiProperty(required: true, openapiContext: ['enum' => ['none', 'invited', 'active', 'locked', null]])]
        public ?string $accessStatus,
        #[ApiProperty(required: true, description: 'Open letter: issued at')]
        public ?\DateTimeImmutable $letterIssuedAt,
        #[ApiProperty(required: true, description: 'Open letter: valid until')]
        public ?\DateTimeImmutable $letterValidUntil,
        #[ApiProperty(required: true, description: 'Working time today')]
        public ?WorkingTimeView $workingTime,
        #[ApiProperty(required: true, description: 'Changes of group and working time to come, by date')]
        public array $plannedWorkingTimes,
        #[ApiProperty(required: true, description: 'Earliest date for a change of group and working time (Y-m-d)')]
        public string $earliestWorkingTimeChange,
        #[ApiProperty(required: true)]
        public ?float $vacationDaysPerYear,
        #[ApiProperty(required: true, description: 'Children: month and year of birth (MM/YYYY), no names')]
        public array $children,
    ) {
    }

    public static function of(StaffMember $m, string $earliest): self
    {
        $time = static fn (array $w): WorkingTimeView => new WorkingTimeView($w['validFrom'], $w['employmentType'], $w['targetMonThu'], $w['targetFri'], $w['weeklyHours']);

        return new self(
            $m->personId, $m->personnelNumber, $m->firstName, $m->lastName, $m->role, $m->employmentType, $m->entryDate, $m->exitDate,
            $m->under18, $m->singleParent, $m->usesApp, $m->sickNoteDayOne, $m->contactPhone, $m->email, $m->accessStatus,
            $m->letterIssuedAt !== null ? new \DateTimeImmutable($m->letterIssuedAt) : null,
            $m->letterValidUntil !== null ? new \DateTimeImmutable($m->letterValidUntil) : null,
            $m->workingTime !== null ? $time($m->workingTime) : null, array_map($time, $m->plannedWorkingTimes), $earliest, $m->vacationDaysPerYear, $m->children,
        );
    }
}
