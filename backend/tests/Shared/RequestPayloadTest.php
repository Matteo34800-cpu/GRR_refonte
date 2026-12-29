<?php

declare(strict_types=1);

namespace App\Tests\Shared;

use App\Tests\Support\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** Règles communes à toutes les données reçues, vues à travers les groupes d'utilisateurs. */
final class RequestPayloadTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser('CHEF', ['statut' => 'administrateur']);
        $this->login('CHEF');
    }

    public function testTextsAreTrimmed(): void
    {
        $this->client->jsonRequest('POST', '/api/admin/groups', ['name' => "  Élèves\n"]);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('Élèves', $this->connection->fetchOne('SELECT nom FROM grr_groupes'));
    }

    #[DataProvider('refusals')]
    public function testInvalidRequestsAreRefusedWithoutDetails(string $body, int $status, string $error): void
    {
        $this->client->request('POST', '/api/admin/groups', server: ['CONTENT_TYPE' => 'application/json'], content: $body);
        self::assertSame(['error' => $error, 'params' => []], json_decode((string) $this->client->getResponse()->getContent(), true));
        self::assertResponseStatusCodeSame($status);
    }

    /** @return iterable<string, array{string, int, string}> */
    public static function refusals(): iterable
    {
        yield 'mal formée' => ['{', 400, 'invalid_parameters'];
        yield 'vide' => ['', 400, 'invalid_parameters'];
        yield 'mauvais type' => ['{"name": ["a"]}', 400, 'invalid_parameters'];
        yield 'champ absent' => ['{}', 400, 'invalid_parameters'];
        yield 'contrainte' => ['{"name": "  "}', 422, 'please_enter_name'];
    }

    public function testListElementsHaveTheirType(): void
    {
        $group = $this->insert('groupes', ['nom' => 'Tous', 'description' => '']);
        $this->client->jsonRequest('PUT', "/api/admin/groups/$group/members", ['members' => ['CHEF', ['x']]]);
        self::assertResponseStatusCodeSame(422);
    }
}
