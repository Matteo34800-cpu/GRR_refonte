<?php

declare(strict_types=1);

namespace App\Account\Api\Administration;

use App\Access\GroupRepository;
use App\Account\Accounts;
use App\Account\Privileges;
use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Authentication\PasswordPolicy;
use App\Authentication\TwoFactor\TwoFactor;
use App\Authentication\TwoFactor\TwoFactorMode;
use App\Localization\Locales;
use App\Mail\MailQueue;
use App\Mail\MailTemplates;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use App\User\UserDetails;
use App\User\UserRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/api/admin/users')]
final readonly class UserController
{
    public function __construct(
        private AdminGuard $guard,
        private UserRepository $users,
        private Accounts $accounts,
        private GroupRepository $groups,
        private PasswordPolicy $passwords,
        private PasswordHasherFactoryInterface $hashers,
        private Settings $settings,
    ) {
    }

    #[Route(methods: ['GET'])]
    public function list(#[CurrentUser] ?User $user, Privileges $privileges): JsonResponse
    {
        $manager = $this->manager($user);
        $users = $this->users->findBy([], ['lastName' => 'ASC', 'firstName' => 'ASC']);
        $summaries = $privileges->summaries($users);

        return new JsonResponse(array_map(static fn (User $user): array => [
            'login' => $user->getUserIdentifier(),
            'name' => $user->lastName().' '.$user->firstName(),
            'email' => $user->email(),
            'privileges' => $summaries[$user->getUserIdentifier()],
            'status' => $user->status()->value,
            'isActive' => $user->isActive(),
            'isLocal' => $user->isLocal(),
            'canEdit' => Accounts::canManage($user, $manager),
            'canDelete' => Accounts::canManage($user, $manager) && $user !== $manager,
        ], $users));
    }

    /** Ce que propose le formulaire, et un compte vide. */
    #[Route('/new', methods: ['GET'])]
    public function blank(#[CurrentUser] ?User $user, FormChoices $choices): JsonResponse
    {
        $manager = $this->manager($user);

        return new JsonResponse([
            ...self::details(new UserDetails(mustChangePassword: true), $this->settings),
            'groups' => [],
            'choices' => $choices->all($manager),
        ]);
    }

    #[Route('/{login}', methods: ['GET'])]
    public function show(string $login, #[CurrentUser] ?User $user, FormChoices $choices, Privileges $privileges, TwoFactor $twoFactor): JsonResponse
    {
        $manager = $this->manager($user);
        $shown = $this->find($login, $manager);
        $groups = $this->groups->idsOf($shown);

        return new JsonResponse([
            ...self::details($shown->details(), $this->settings),
            'groups' => $groups,
            'choices' => $choices->all($manager, $groups),
            'isSelf' => $shown === $manager,
            'hasTwoFactor' => TwoFactorMode::Off !== $twoFactor->mode(),
            'privileges' => $privileges->of($shown),
        ]);
    }

    /** « sendsMail » : envoyer son identifiant et son mot de passe à la personne. */
    #[Route(methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] ?User $user, MailTemplates $templates, MailQueue $mails, Locales $locales, TranslatorInterface $translator): JsonResponse
    {
        $manager = $this->manager($user);
        $payload = Payload::of($request);
        $details = UserDetails::fromPayload($payload);
        $created = $this->accounts->create($payload->string('login'), $details, $payload->ints('groups'), $this->hash($payload, $details), $manager);
        if ($payload->bool('sendsMail') && '' !== $details->email) {
            $locale = $locales->orDefault($details->preferences->locale);
            $message = $templates->fill('creationcompte', $locale, [
                'identifiant' => $created->getUserIdentifier(),
                'nom' => $created->lastName(),
                'prenom' => $created->firstName(),
                'formnom' => $created->lastName(),
                'formprenom' => $created->firstName(),
                'formemail' => $created->email(),
                'motdepasse' => $details->isLocal ? $payload->password() : $translator->trans('mail_compte_mdp_externe', locale: $locale),
            ]);
            if (null !== $message) {
                $mails->add($message, [$created->email()]);
            }
        }

        return new JsonResponse(['login' => $created->getUserIdentifier()], 201);
    }

    #[Route('/{login}', methods: ['PUT'])]
    public function update(string $login, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $manager = $this->manager($user);
        $payload = Payload::of($request);
        $details = UserDetails::fromPayload($payload);
        $updated = $this->find($login, $manager);
        $this->accounts->update($updated, $details, $payload->ints('groups'), $this->hash($payload, $details), $manager);
        if ($payload->bool('resetsTwoFactor')) {
            $this->accounts->resetTwoFactor($updated);
        }

        return new JsonResponse(null, 204);
    }

    #[Route('/{login}', methods: ['DELETE'])]
    public function delete(string $login, #[CurrentUser] ?User $user): JsonResponse
    {
        $manager = $this->manager($user);
        $deleted = $this->find($login, $manager);
        if ($deleted === $manager) {
            throw new ApiProblem(403, 'norights');
        }
        $this->accounts->remove($deleted);

        return new JsonResponse(null, 204);
    }

    /** Les comptes sur lesquels cette personne n'a pas la main, dont le sien, sont ignorés. */
    #[Route('/bulk', methods: ['POST'], priority: 1)]
    public function bulk(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $manager = $this->manager($user);
        $payload = Payload::of($request);
        $apply = match ($payload->string('action')) {
            'activate' => fn (User $chosen) => $this->accounts->activate($chosen, true),
            'deactivate' => fn (User $chosen) => $this->accounts->activate($chosen, false),
            'delete' => $this->accounts->remove(...),
            default => throw new ApiProblem(400, 'invalid_parameters'),
        };
        $chosen = array_filter(
            $this->users->findBy(['login' => $payload->strings('logins')]),
            static fn (User $candidate): bool => $candidate !== $manager && Accounts::canManage($candidate, $manager),
        );
        array_walk($chosen, static fn (User $candidate) => $apply($candidate));

        return new JsonResponse(['count' => \count($chosen)]);
    }

    private function manager(?User $user): User
    {
        $this->guard->open(AdminPage::Users, $user);

        return $user ?? throw new ApiProblem(403, 'norights');
    }

    private function find(string $login, User $manager): User
    {
        $user = $this->users->find($login) ?? throw new ApiProblem(404, 'invalid_parameters');

        return Accounts::canManage($user, $manager) ? $user : throw new ApiProblem(403, 'norights');
    }

    /** Nul si aucun mot de passe n'est saisi, ou s'il est vérifié ailleurs. */
    private function hash(Payload $payload, UserDetails $details): ?string
    {
        $password = $payload->password();
        if ('' === $password || !$details->isLocal) {
            return null;
        }
        $this->passwords->check($password);

        return $this->hashers->getPasswordHasher(User::class)->hash($password);
    }

    /** @return array{details: array<string, mixed>} */
    private static function details(UserDetails $details, Settings $settings): array
    {
        return ['details' => [
            ...get_object_vars($details),
            'preferences' => [
                ...get_object_vars($details->preferences),
                'site' => $details->preferences->site ?: $settings->int('default_site'),
                'area' => $details->preferences->area ?: $settings->int('default_area'),
                'room' => $details->preferences->room ?: $settings->int('default_room'),
            ],
        ]];
    }
}
