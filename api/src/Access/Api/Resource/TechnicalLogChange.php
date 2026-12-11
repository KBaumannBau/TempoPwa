<?php

declare(strict_types=1);

namespace App\Access\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;

final readonly class TechnicalLogChange
{
    public function __construct(
        #[ApiProperty(required: true)]
        public string $field,
        #[ApiProperty(required: true)]
        public ?string $old,
        #[ApiProperty(required: true)]
        public ?string $new,
    ) {
    }
}
