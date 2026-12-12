<?php

declare(strict_types=1);

namespace App\MasterData\Api\Resource;

use Symfony\Component\Validator\Constraints as Assert;

final class SiteAssignmentRequest
{
    #[Assert\Uuid]
    public ?string $personId = null;
}
