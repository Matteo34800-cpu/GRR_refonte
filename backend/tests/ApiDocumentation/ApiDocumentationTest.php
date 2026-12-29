<?php

declare(strict_types=1);

namespace App\Tests\ApiDocumentation;

use App\Tests\Support\DatabaseTestCase;

final class ApiDocumentationTest extends DatabaseTestCase
{
    public function testAnyoneOpensTheDocumentationOfThePublicApi(): void
    {
        $this->client->request('GET', '/api/docs');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/html; charset=UTF-8');
        self::assertSelectorExists('#swagger-ui');
        // Rien ne vient d'un autre site : la page marche aussi sur un réseau fermé
        self::assertSelectorNotExists('script[src], link[href], img[src]');
    }

    public function testDescribesOnlyThePublicApi(): void
    {
        $paths = $this->getJson('/api/docs.json')['paths'];
        self::assertCount(15, $paths);
        self::assertSame([], preg_grep('~^/api/v1/~', array_keys($paths), \PREG_GREP_INVERT));
    }

    public function testEveryPublicOperationIsExplained(): void
    {
        foreach ($this->getJson('/api/docs.json')['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                self::assertNotEmpty($operation['summary'] ?? '', "$method $path");
                self::assertNotEmpty($operation['tags'] ?? [], "$method $path");
                self::assertArrayHasKey('default', $operation['responses'], "$method $path");
            }
        }
    }

    public function testOnlySomeOperationsNeedNoToken(): void
    {
        $open = [];
        foreach ($this->getJson('/api/docs.json')['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                if ([] === ($operation['security'] ?? [])) {
                    $open[] = "$method $path";
                }
            }
        }
        sort($open);
        self::assertSame(['get /api/v1/status', 'post /api/v1/auth/token', 'post /api/v1/auth/token/verify'], $open);
    }

    public function testOnlyAdministratorsReadTheInternalApi(): void
    {
        $this->getJson('/api/docs/internal.json', 401);
        $this->createUser('ALICE');
        $this->login('ALICE');
        $this->getJson('/api/docs/internal.json', 403);
        $this->client->request('GET', '/api/docs/internal');
        self::assertResponseStatusCodeSame(403);
    }

    public function testGroupsTheInternalApiByFeature(): void
    {
        $this->createUser('ADMIN', ['statut' => 'administrateur']);
        $this->login('ADMIN');
        $this->client->request('GET', '/api/docs/internal');
        self::assertResponseIsSuccessful();

        $paths = $this->getJson('/api/docs/internal.json')['paths'];
        self::assertSame(['Booking'], $paths['/api/bookings']['post']['tags']);
        self::assertArrayHasKey('application/json', $paths['/api/bookings']['post']['requestBody']['content']);
        self::assertSame(['Resource'], $paths['/api/admin/areas']['post']['tags']);
        self::assertArrayNotHasKey('/api/v1/status', $paths);
        self::assertArrayNotHasKey('/api/docs', $paths);
    }
}
