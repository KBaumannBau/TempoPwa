<?php

declare(strict_types=1);

namespace App\Access\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Access\Api\State\IssueLetterProcessor;

/** Letter with a one-time password for the first sign-in (format XXXX-XXXX, 14 days); shown only this once. */
#[ApiResource(
    shortName: 'OfficeUserLetter',
    operations: [
        new Post(
            uriTemplate: '/office/users/{id}/letter',
            status: 200,
            input: false,
            read: false,
            security: "is_granted('action:issueLetter') and is_granted('office.admin')",
            processor: IssueLetterProcessor::class,
            openapi: new Operation(
                tags: ['Office Admin'],
                summary: 'Issue a new letter (first sign-in, forgotten password, new phone)',
                description: 'Older letters and the current password stop working. The phone stays signed in (a lost phone: lock the access). The one-time password is returned only this once and is stored only as a hash.',
                responses: [404 => new Response('user_not_found'), 409 => new Response('account_locked')],
            ),
        ),
    ],
    formats: ['json' => ['application/json']],
)]
final readonly class IssuedLetterView
{
    public function __construct(
        #[ApiProperty(identifier: true, required: true)]
        public string $username,
        #[ApiProperty(required: true, example: 'K7PM-3XQ9')]
        public string $oneTimePassword,
        #[ApiProperty(required: true)]
        public \DateTimeImmutable $validUntil,
    ) {
    }
}
