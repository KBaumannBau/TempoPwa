<?php

declare(strict_types=1);

namespace App\Authorization\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;

final readonly class RightsPermission
{
    /**
     * @param array<string, string> $scopes role => all, own_sites, self or none
     */
    public function __construct(
        #[ApiProperty(required: true, example: 'payroll.hours')]
        public string $key,
        #[ApiProperty(required: true, description: 'German text of the rights table')]
        public string $label,
        #[ApiProperty(required: true, description: 'Scope per role key: all, own_sites, self or none', openapiContext: ['type' => 'object', 'additionalProperties' => ['type' => 'string', 'enum' => ['all', 'own_sites', 'self', 'none']]])]
        public array $scopes,
    ) {
    }
}
