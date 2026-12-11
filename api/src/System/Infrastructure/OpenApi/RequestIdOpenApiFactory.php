<?php

declare(strict_types=1);

namespace App\System\Infrastructure\OpenApi;

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use ApiPlatform\OpenApi\Model\MediaType;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\Model\Response;
use ApiPlatform\OpenApi\OpenApi;
use App\System\Infrastructure\Observability\RequestId;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;

/**
 * Writes the logging contract into the REST API spec (docs/api/logging.md):
 * - every operation takes the optional header X-Request-Id and every response returns it,
 * - every error response is application/problem+json with `requestId` (schema Problem),
 * - every operation documents 500 with the request id to quote when reporting the error.
 */
#[AsDecorator('api_platform.openapi.factory')]
final readonly class RequestIdOpenApiFactory implements OpenApiFactoryInterface
{
    private const METHODS = ['Get', 'Put', 'Post', 'Delete', 'Patch'];
    private const PROBLEM_REF = '#/components/schemas/Problem';

    public function __construct(private OpenApiFactoryInterface $decorated)
    {
    }

    /** @param array<string, mixed> $context */
    public function __invoke(array $context = []): OpenApi
    {
        $openApi = ($this->decorated)($context);

        $schemas = $openApi->getComponents()->getSchemas() ?? new \ArrayObject();
        $schemas['Problem'] = new \ArrayObject(self::problemSchema());
        foreach (['Error', 'ConstraintViolation'] as $name) {
            $schema = $schemas[$name] ?? null;
            if ($schema instanceof \ArrayObject && isset($schema['properties']) && \is_array($schema['properties'])) {
                $properties = $schema['properties'];
                $properties['requestId'] = self::requestIdProperty();
                $schema['properties'] = $properties;
            }
        }
        $openApi = $openApi->withComponents($openApi->getComponents()->withSchemas($schemas));

        foreach ($openApi->getPaths()->getPaths() as $path => $item) {
            if (\is_string($path) && $item instanceof PathItem) {
                $openApi->getPaths()->addPath($path, $this->pathItem($item));
            }
        }

        return $openApi;
    }

    private function pathItem(PathItem $item): PathItem
    {
        foreach (self::METHODS as $method) {
            $operation = $item->{'get'.$method}();
            if ($operation instanceof Operation) {
                $item = $item->{'with'.$method}($this->operation($operation));
            }
        }

        return $item;
    }

    private function operation(Operation $operation): Operation
    {
        $operation = $operation->withParameter(new Parameter(
            name: RequestId::HEADER,
            in: 'header',
            description: 'Optional correlation id chosen by the client (8–128 characters A–Z a–z 0–9 . _ : -), e.g. a UUID per call. Missing or invalid: the server creates one. Returned in the response header X-Request-Id and in error responses as requestId.',
            schema: ['type' => 'string', 'pattern' => '^[A-Za-z0-9._:-]{8,128}$'],
            example: '01938f3e-7c1a-7b2e-9f00-3c2d1e0a4b5c',
        ));

        $responses = $operation->getResponses() ?? [];
        if (!isset($responses[500]) && !isset($responses['500'])) {
            $responses[500] = new Response('Unexpected error. The body (application/problem+json) holds requestId; quote it when reporting the error.');
        }

        foreach ($responses as $status => $response) {
            if (!$response instanceof Response) {
                continue;
            }
            $headers = $response->getHeaders() ?? new \ArrayObject();
            $headers[RequestId::HEADER] = new \ArrayObject([
                'description' => 'Correlation id of this request (the one sent by the client or a new one). Same value as requestId in error responses, in the API logs and in the audit log.',
                'schema' => ['type' => 'string'],
            ]);
            $response = $response->withHeaders($headers);

            if ((int) $status >= 400 && ($response->getContent() === null || \count($response->getContent()) === 0)) {
                $response = $response->withContent(new \ArrayObject([
                    'application/problem+json' => new MediaType(schema: new \ArrayObject(['$ref' => self::PROBLEM_REF])),
                ]));
            }
            $operation = $operation->withResponse($status, $response);
        }

        return $operation;
    }

    /** @return array<string, mixed> */
    private static function problemSchema(): array
    {
        return [
            'type' => 'object',
            'description' => 'Error response (RFC 9457 problem details). code is the machine-readable reason the apps switch on; requestId links the error with the server logs (docs/api/logging.md).',
            'required' => ['status', 'requestId'],
            'properties' => [
                'type' => ['type' => 'string', 'example' => '/errors/access/invalid_credentials'],
                'title' => ['type' => 'string'],
                'status' => ['type' => 'integer', 'example' => 401],
                'detail' => ['type' => 'string'],
                'code' => ['type' => 'string', 'description' => 'Business reason, e.g. invalid_credentials, temporarily_locked, office_session_expired'],
                'requestId' => self::requestIdProperty(),
                'remainingAttempts' => ['type' => 'integer', 'description' => 'Only with invalid_credentials and invalid_code'],
                'lockedUntil' => ['type' => 'string', 'format' => 'date-time', 'description' => 'Only with temporarily_locked'],
            ],
        ];
    }

    /** @return array<string, string> */
    private static function requestIdProperty(): array
    {
        return ['type' => 'string', 'description' => 'Correlation id of the request (same as the response header X-Request-Id)', 'example' => '01938f3e-7c1a-7b2e-9f00-3c2d1e0a4b5c'];
    }
}
