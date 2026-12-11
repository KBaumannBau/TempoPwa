<?php

declare(strict_types=1);

namespace App\Access\Api\Resource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Access\Api\State\OfficeLoginProcessor;
use App\Access\Api\State\OfficeLogoutProcessor;
use App\Access\Api\State\OfficeMeProvider;
use App\Access\Api\State\OfficeSecondFactorProcessor;
use App\Access\Api\State\OfficeSetPasswordProcessor;

/** Sign-in at an office computer (ADR 0005): same account and password as on the phone, own short session. */
#[ApiResource(
    shortName: 'OfficeAuth',
    operations: [
        new Post(
            uriTemplate: '/office/auth/login',
            status: 200,
            input: OfficeLoginRequest::class,
            output: OfficeSessionView::class,
            processor: OfficeLoginProcessor::class,
            // endsAt and idleTimeoutSeconds are null (not missing) while the own password is missing
            normalizationContext: ['skip_null_values' => false],
            openapi: new Operation(
                tags: ['Office Authentication'],
                summary: 'Sign in at an office computer',
                description: <<<'TXT'
                    E-mail address (or personnel number) and the same password as on the phone. Only for persons with
                    the right `office.use` (docs/rights.md), otherwise 403 `office_not_permitted`.

                    Correct password: `secondFactor: "required"` (or `"setup_required"` with `secondFactorSetup` at the
                    first office sign-in) and the cookie `tempo_office_second_factor` (10 minutes); next
                    `POST /api/office/auth/second-factor`. Only then the office session starts. **The phone stays signed in.**

                    One-time password from the letter: for persons with `office.use` the answer is
                    `passwordChangeRequired: true`, plus the cookie `tempo_office_registration` (10 minutes); next
                    `POST /api/office/auth/password`. Others get 403 `register_on_phone` and register on the phone.
                    TXT,
                responses: [401 => new Response(OpenApiResponses::UNAUTHORIZED), 403 => new Response(OpenApiResponses::FORBIDDEN), 410 => new Response(OpenApiResponses::GONE), 422 => new Response(OpenApiResponses::UNPROCESSABLE), 429 => new Response(OpenApiResponses::TOO_MANY)],
            ),
        ),
        new Post(
            uriTemplate: '/office/auth/password',
            status: 200,
            input: PasswordRequest::class,
            output: OfficeSessionView::class,
            processor: OfficeSetPasswordProcessor::class,
            normalizationContext: ['skip_null_values' => false],
            openapi: new Operation(
                tags: ['Office Authentication'],
                summary: 'Set the own password at the office after signing in with the letter',
                description: <<<'TXT'
                    Needs the cookie `tempo_office_registration` from `POST /api/office/auth/login`. Same rules as on the
                    phone: at least 8 characters, one letter and one digit, not the username or the one-time password.
                    On success the account is active; next the second factor is set up (`secondFactor: "setup_required"`,
                    `POST /api/office/auth/second-factor`). No device is registered: the phone is linked when the person
                    signs in there with the new password.
                    TXT,
                responses: [401 => new Response(OpenApiResponses::UNAUTHORIZED), 403 => new Response(OpenApiResponses::FORBIDDEN), 410 => new Response(OpenApiResponses::GONE), 422 => new Response(OpenApiResponses::UNPROCESSABLE)],
            ),
        ),
        new Post(
            uriTemplate: '/office/auth/second-factor',
            status: 200,
            input: SecondFactorRequest::class,
            output: OfficeSessionView::class,
            processor: OfficeSecondFactorProcessor::class,
            normalizationContext: ['skip_null_values' => false],
            openapi: new Operation(
                tags: ['Office Authentication'],
                summary: 'Second factor at the office: code of the authenticator app or a recovery code',
                description: <<<'TXT'
                    Needs the cookie `tempo_office_second_factor` from the login (or from setting the password). Accepts
                    the 6-digit TOTP code (a code works once) or one of the recovery codes. At the setup the first correct
                    code confirms the app and the answer carries 10 `recoveryCodes`, shown only this once.
                    Starts the office session (`tempo_office`). Wrong codes count like wrong passwords: 401 `invalid_code`
                    with `remainingAttempts`, after 5 a lock (429). Expired or missing cookie: 401 `second_factor_expired`.
                    TXT,
                responses: [401 => new Response(OpenApiResponses::UNAUTHORIZED), 403 => new Response(OpenApiResponses::FORBIDDEN), 422 => new Response(OpenApiResponses::UNPROCESSABLE), 429 => new Response(OpenApiResponses::TOO_MANY)],
            ),
        ),
        new Get(
            uriTemplate: '/office/auth/me',
            output: OfficeSessionView::class,
            provider: OfficeMeProvider::class,
            normalizationContext: ['skip_null_values' => false],
            openapi: new Operation(
                tags: ['Office Authentication'],
                summary: 'Who is signed in at this office computer?',
                description: 'Counts as activity and moves the end of the session. An ended session is answered with 401 office_session_expired.',
                responses: [401 => new Response(OpenApiResponses::UNAUTHORIZED), 403 => new Response(OpenApiResponses::FORBIDDEN)],
            ),
        ),
        new Post(
            uriTemplate: '/office/auth/logout',
            status: 204,
            input: false,
            output: false,
            read: false,
            processor: OfficeLogoutProcessor::class,
            openapi: new Operation(
                tags: ['Office Authentication'],
                summary: 'Sign out at this office computer',
                description: 'Ends the office session immediately; the cookie is deleted. The phone stays signed in.',
                responses: [401 => new Response(OpenApiResponses::UNAUTHORIZED)],
            ),
        ),
    ],
    formats: ['json' => ['application/json']],
)]
final class OfficeAuth
{
}
