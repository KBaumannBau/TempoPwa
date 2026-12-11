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
                    Same username and password as on the phone. Starts an office session: HttpOnly session cookie
                    `tempo_office` (path `/api/office`), ends after 30 minutes without a request and after 10 hours at
                    the latest. **The phone stays signed in.**

                    One-time password from the letter: for persons with an office role the answer is
                    `passwordChangeRequired: true` without a session, plus the cookie `tempo_office_registration`
                    (10 minutes); next `POST /api/office/auth/password`. Persons without an office role get
                    403 `register_on_phone` and register in the app on the phone.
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
            openapi: new Operation(
                tags: ['Office Authentication'],
                summary: 'Set the own password at the office after signing in with the letter',
                description: <<<'TXT'
                    Needs the cookie `tempo_office_registration` from `POST /api/office/auth/login`. Same rules as on the
                    phone: at least 8 characters, one letter and one digit, not the username or the one-time password.
                    On success the account is active and the office session starts (`tempo_office`). No device is
                    registered: the phone is linked when the person signs in there with the new password.
                    TXT,
                responses: [401 => new Response(OpenApiResponses::UNAUTHORIZED), 403 => new Response(OpenApiResponses::FORBIDDEN), 410 => new Response(OpenApiResponses::GONE), 422 => new Response(OpenApiResponses::UNPROCESSABLE)],
            ),
        ),
        new Get(
            uriTemplate: '/office/auth/me',
            output: OfficeSessionView::class,
            provider: OfficeMeProvider::class,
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
