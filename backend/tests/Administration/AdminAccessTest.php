<?php

declare(strict_types=1);

namespace App\Tests\Administration;

use App\Tests\Support\DatabaseTestCase;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class AdminAccessTest extends DatabaseTestCase
{
    /** Pour qu'aucune adresse ajoutée plus tard ne reste ouverte à tous. */
    public function testEveryAddressSaysWhoMayUseIt(): void
    {
        $open = [];
        foreach (self::getContainer()->get(RouterInterface::class)->getRouteCollection() as $route) {
            // Le menu se refuse lui-même à qui ne peut ouvrir aucune page
            if (!str_starts_with($route->getPath(), '/api/admin') || '/api/admin/menu' === $route->getPath()) {
                continue;
            }
            [$class, $method] = [...explode('::', (string) $route->getDefault('_controller')), '__invoke'];
            \assert(class_exists($class));
            if ([] === (new \ReflectionClass($class))->getAttributes(IsGranted::class) && [] === (new \ReflectionMethod($class, $method))->getAttributes(IsGranted::class)) {
                $open[] = $route->getPath();
            }
        }
        self::assertSame([], $open);
    }

    public function testExplainsARefusal(): void
    {
        $this->createUser('ALICE');
        $this->getJson('/api/admin/groups', 401);
        $this->login('ALICE');
        self::assertSame('norights', $this->getJson('/api/admin/groups', 403)['error']);
        self::assertSame('norights', $this->getJson('/api/admin/settings/admin_page_generale', 403)['error']);
    }

    public function testDoesNotNameClassesWhenSomethingIsMissing(): void
    {
        $this->createUser('CHEF', ['statut' => 'administrateur']);
        $this->login('CHEF');
        self::assertSame('invalid_parameters', $this->getJson('/api/admin/users/ABSENT', 404)['error']);
    }
}
