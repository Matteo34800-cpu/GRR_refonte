<?php

declare(strict_types=1);

namespace App\ExternalLogin\Api;

use App\Administration\AdminPage;
use App\ExternalLogin\Ldap\LdapAccess;
use App\ExternalLogin\Ldap\LdapConfiguration;
use App\ExternalLogin\Ldap\LdapFailure;
use App\ExternalLogin\Ldap\LdapServer;
use App\Shared\Api\ApiProblem;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Accès à l'annuaire : son adresse, puis le chemin où chercher. */
#[Route('/api/admin/ldap')]
#[IsGranted(AdminPage::Ldap->value)]
final readonly class LdapController
{
    public function __construct(private LdapConfiguration $configuration, private LdapServer $server)
    {
    }

    /** Accès enregistré, sans son mot de passe, et ce qui ne va pas. */
    #[Route(methods: ['GET'])]
    public function show(): JsonResponse
    {
        $access = $this->configuration->isAvailable() ? $this->configuration->access() : null;
        if (null === $access) {
            return new JsonResponse(['access' => null, 'connectionProblem' => null, 'pathProblem' => null]);
        }
        [$connectionProblem, $pathProblem] = $this->test($access);

        return new JsonResponse([
            'access' => ['password' => null, 'hasPassword' => '' !== $access->password] + get_object_vars($access),
            'connectionProblem' => $connectionProblem,
            'pathProblem' => $pathProblem,
        ]);
    }

    /** Essaie une adresse et propose les chemins de l'annuaire. */
    #[Route('/paths', methods: ['POST'])]
    public function paths(#[MapRequestPayload] LdapForm $form): JsonResponse
    {
        try {
            $this->server->connect($this->read($form));
        } catch (LdapFailure $failure) {
            throw new ApiProblem(422, $failure->getMessage());
        }

        return new JsonResponse(['paths' => $this->server->paths()]);
    }

    /** Un chemin où la recherche échoue est quand même enregistré, avec un avertissement. */
    #[Route(methods: ['PUT'])]
    public function save(#[MapRequestPayload(validationGroups: ['Default', LdapForm::WITH_PATH])] LdapForm $form): JsonResponse
    {
        $access = $this->read($form);
        $this->configuration->save($access);

        return new JsonResponse(['problems' => array_values(array_filter($this->test($access)))]);
    }

    private function read(LdapForm $form): LdapAccess
    {
        return $this->configuration->isAvailable() ? $form->access($this->configuration->access()) : throw new ApiProblem(422, 'LDAPinactive');
    }

    /** @return array{?string, ?string} problème de connexion, puis de chemin : des clés de traduction */
    private function test(LdapAccess $access): array
    {
        try {
            $this->server->connect($access);
        } catch (LdapFailure $failure) {
            return [$failure->getMessage(), null];
        }
        $entries = $this->server->search($access->base, "(&(objectClass=*){$access->filter})", ['dn'], 1);
        $kind = '' === $access->filter ? 'chemin' : 'chemin_filtre';

        return [null, match ($entries) {
            null => "admin_config_ldap_{$kind}_invalide",
            [] => "admin_config_ldap_{$kind}_vide",
            default => null,
        }];
    }
}
