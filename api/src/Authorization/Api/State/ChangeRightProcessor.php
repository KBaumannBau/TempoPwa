<?php

declare(strict_types=1);

namespace App\Authorization\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Authorization\Api\Resource\RightChangeRequest;
use App\Authorization\Api\Resource\RightsMatrix;
use App\Authorization\Application\RightsAdministration;

/**
 * @implements ProcessorInterface<RightChangeRequest, RightsMatrix>
 */
final readonly class ChangeRightProcessor implements ProcessorInterface
{
    public function __construct(private RightsAdministration $rights, private RightsMatrixProvider $matrix)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): RightsMatrix
    {
        $this->rights->change($data->role, $data->permission, $data->scope);

        return $this->matrix->provide($operation);
    }
}
