<?php

declare(strict_types=1);

namespace App\Access\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;

/**
 * The person at the office computer and the state of the sign-in (ADR 0005):
 * - passwordChangeRequired: after the one-time password from the letter, set the own password first
 * - secondFactor "required" or "setup_required": enter the code of the authenticator app (or set it up first)
 * - otherwise the session runs: endsAt and idleTimeoutSeconds are set; recoveryCodes only right after the setup
 */
final readonly class OfficeSessionView
{
    public const SECOND_FACTOR_REQUIRED = 'required';
    public const SECOND_FACTOR_SETUP_REQUIRED = 'setup_required';

    /** @param list<string>|null $recoveryCodes */
    public function __construct(
        #[ApiProperty(required: true)]
        public AccountView $account,
        #[ApiProperty(required: true, description: 'End of the session if there is no further request (UTC, ISO 8601); every request moves it, up to the maximum duration. Null until the session runs.')]
        public ?string $endsAt,
        #[ApiProperty(required: true, description: 'Idle timeout in seconds (1800). Null until the session runs.')]
        public ?int $idleTimeoutSeconds,
        #[ApiProperty(required: true, description: 'true after the one-time password from the letter: set the own password with POST /api/office/auth/password first')]
        public bool $passwordChangeRequired = false,
        #[ApiProperty(required: true, description: 'Next step: "required" = code from the authenticator app, "setup_required" = set up the app first (secondFactorSetup), null = session runs', openapiContext: ['type' => 'string', 'enum' => ['required', 'setup_required'], 'nullable' => true])]
        public ?string $secondFactor = null,
        #[ApiProperty(required: true, description: 'Only with secondFactor "setup_required"')]
        public ?SecondFactorSetupView $secondFactorSetup = null,
        #[ApiProperty(required: true, description: 'Only right after setting up the second factor: 10 one-time codes for a lost phone, shown once', openapiContext: ['type' => 'array', 'items' => ['type' => 'string'], 'nullable' => true])]
        public ?array $recoveryCodes = null,
    ) {
    }

    /** @param list<string> $recoveryCodes */
    public static function session(AccountView $account, \DateTimeImmutable $endsAt, int $idleTimeoutSeconds, array $recoveryCodes = []): self
    {
        return new self($account, $endsAt->setTimezone(new \DateTimeZone('UTC'))->format(\DATE_ATOM), $idleTimeoutSeconds, recoveryCodes: $recoveryCodes === [] ? null : $recoveryCodes);
    }

    public static function passwordChangeRequired(AccountView $account): self
    {
        return new self($account, null, null, true);
    }

    public static function secondFactorRequired(AccountView $account, ?SecondFactorSetupView $setup): self
    {
        return new self($account, null, null, secondFactor: $setup === null ? self::SECOND_FACTOR_REQUIRED : self::SECOND_FACTOR_SETUP_REQUIRED, secondFactorSetup: $setup);
    }
}
