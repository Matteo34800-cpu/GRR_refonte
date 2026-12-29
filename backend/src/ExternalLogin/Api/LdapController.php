<?php

declare(strict_types=1);

namespace App\ExternalLogin\Api;

use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\ExternalLogin\Ldap\LdapAccess;
use App\ExternalLogin\Ldap\LdapConfiguration;
use App\ExternalLogin\Ldap\LdapFailure;
use App\ExternalLogin\Ldap\LdapServer;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Accès à l'annuaire : son adresse, puis le chemin où chercher. */
#[Route('/api/admin/ldap')]
final readonly class LdapController
{
    private const ADDRESS = '#^ldaps?://[a-zA-Z0-9.\-:]+$#';
    private const PATH = '/^[a-zA-Z0-9]+=[^,]*(,\s*[a-zA-Z0-9]+=[^,]*)*$/';

    public function __construct(private AdminGuard $guard, private LdapConfiguration $configuration, private LdapServer $server)
    {
    }

    /** Accès enregistré, sans son mot de passe, et ce qui ne va pas. */
    #[Route(methods: ['GET'])]
    public function show(#[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Ldap, $user);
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
    public function paths(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Ldap, $user);
        try {
            $this->server->connect($this->read(Payload::of($request)));
        } catch (LdapFailure $failure) {
            throw new ApiProblem(422, $failure->getMessage());
        }

        return new JsonResponse(['paths' => $this->server->paths()]);
    }

    /** Un chemin où la recherche échoue est quand même enregistré, avec un avertissement. */
    #[Route(methods: ['PUT'])]
    public function save(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Ldap, $user);
        $access = $this->read(Payload::of($request));
        if ('' !== $access->base && 1 !== preg_match(self::PATH, $access->base)) {
            throw new ApiProblem(422, 'admin_config_ldap_chemin_invalide');
        }
        if (!self::isFilter($access->filter)) {
            throw new ApiProblem(422, 'admin_config_ldap_chemin_filtre_invalide');
        }
        $this->configuration->save($access);

        return new JsonResponse(['problems' => array_values(array_filter($this->test($access)))]);
    }

    /** Un mot de passe nul est celui déjà enregistré pour ce compte. */
    private function read(Payload $payload): LdapAccess
    {
        if (!$this->configuration->isAvailable()) {
            throw new ApiProblem(422, 'LDAPinactive');
        }
        $address = $payload->string('address');
        if (1 !== preg_match(self::ADDRESS, $address)) {
            throw new ApiProblem(422, 'admin_config_ldap_adresse_invalide');
        }
        $port = $payload->int('port');
        if ($port < 1 || $port > 65535) {
            throw new ApiProblem(400, 'invalid_parameters');
        }
        $login = $payload->string('login');
        $known = $this->configuration->access();
        // Pour un autre serveur, il faut le saisir de nouveau : il ne doit pas partir n'importe où
        $keeps = null !== $known && $known->login === $login && $known->address === $address && $known->port === $port;
        $password = null === $payload->raw('password') ? ($keeps ? $known->password : '') : $payload->password();

        return new LdapAccess($address, $port, $login, $password, $payload->bool('usesTls'), $payload->string('base'), $payload->string('filter'));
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

    private static function isFilter(string $filter): bool
    {
        return '' === $filter || (str_starts_with($filter, '(') && str_ends_with($filter, ')') && substr_count($filter, '(') === substr_count($filter, ')'));
    }
}
