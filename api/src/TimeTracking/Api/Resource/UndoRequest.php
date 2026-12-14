<?php

declare(strict_types=1);

namespace App\TimeTracking\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;

final class UndoRequest
{
    #[Assert\NotBlank]
    #[Assert\Uuid]
    #[ApiProperty(description: 'Id of the undo, made on the phone (idempotent)')]
    public string $eventId = '';
}
