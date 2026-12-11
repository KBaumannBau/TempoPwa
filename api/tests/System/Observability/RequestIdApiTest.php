<?php

declare(strict_types=1);

namespace App\Tests\System\Observability;

use ApiPlatform\Test\ApiTestCase;

/** The logging contract over HTTP (docs/api/logging.md): header on every response, requestId in every error. */
final class RequestIdApiTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;

    public function testIdOfTheClientComesBackInHeaderAndProblem(): void
    {
        $response = static::createClient()->request('GET', '/api/office/auth/me', ['headers' => ['Accept' => 'application/json', 'X-Request-Id' => 'office-call-0001']]);

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('X-Request-Id', 'office-call-0001');
        self::assertJsonContains(['code' => 'unauthenticated', 'requestId' => 'office-call-0001']);
        self::assertStringStartsWith('application/problem+json', (string) $response->getHeaders(false)['content-type'][0]);
    }

    public function testServerCreatesAnIdWhenTheClientSendsNone(): void
    {
        $response = static::createClient()->request('GET', '/api/health', ['headers' => ['Accept' => 'application/json']]);

        self::assertResponseIsSuccessful();
        self::assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $response->getHeaders()['x-request-id'][0] ?? '');
    }

    public function testErrorsOfApiPlatformCarryTheIdToo(): void
    {
        static::createClient()->request('POST', '/api/office/auth/login', ['headers' => ['Accept' => 'application/json', 'Content-Type' => 'application/json', 'X-Request-Id' => 'broken-json-0001'], 'body' => '{not json']);

        self::assertResponseStatusCodeSame(400);
        self::assertJsonContains(['requestId' => 'broken-json-0001']);
    }

    public function testSpecDocumentsTheHeaderAndTheProblemSchema(): void
    {
        $response = static::createClient()->request('GET', '/api/docs.jsonopenapi', ['headers' => ['Accept' => 'application/vnd.openapi+json']]);
        /** @var array{paths: array<string, array<string, array{parameters: list<array{name: string}>, responses: array<int|string, array<string, mixed>>}>>, components: array{schemas: array<string, array<string, mixed>>}} $spec */
        $spec = $response->toArray();

        self::assertArrayHasKey('Problem', $spec['components']['schemas']);
        foreach ($spec['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                self::assertContains('X-Request-Id', array_column($operation['parameters'], 'name'), "$method $path");
                self::assertArrayHasKey('500', $operation['responses'], "$method $path");
                foreach ($operation['responses'] as $status => $documented) {
                    self::assertArrayHasKey('headers', $documented, "$method $path $status");
                }
            }
        }
    }
}
