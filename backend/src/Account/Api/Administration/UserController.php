<?php

declare(strict_types=1);

namespace App\Account\Api\Administration;

use App\Access\GroupRepository;
use App\Account\Accounts;
use App\Account\Privileges;
use App\Administration\AdminPage;
use App\Authentication\PasswordPolicy;
use App\Authentication\TwoFactor\TwoFactor;
use App\Authentication\TwoFactor\TwoFactorMode;
use App\Localization\Locales;
use App\Mail\MailQueue;
use App\Mail\MailTemplates;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use App\User\UserDetails;
use App\User\UserRepository;
use App\User\UserVoter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/api/admin/users')]
#[IsGranted(AdminPage::Users->value)]
final readonly class UserController
{
    public function __construct(
        private UserRepository $users,
        private Accounts $accounts,
        private GroupRepository $groups,
        private PasswordPolicy $passwords,
        private PasswordHasherFactoryInterface $hashers,
        private Settings $settings,
    ) {
    }

    #[Route(methods: ['GET'])]
    public function list(#[CurrentUser] User $manager, Privileges $privileges): JsonResponse
    {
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
            'canEdit' => $manager->canManage($user),
            'canDelete' => $manager->canManage($user) && $user !== $manager,
        ], $users));
    }

    /** Ce que propose le formulaire, et un compte vide. */
    #[Route('/new', methods: ['GET'])]
    public function blank(#[CurrentUser] User $manager, FormChoices $choices): JsonResponse
    {
        return new JsonResponse([
            ...self::details(new UserDetails(mustChangePassword: true), $this->settings),
            'groups' => [],
            'choices' => $choices->all($manager),
        ]);
    }

    #[Route('/{login:user}', methods: ['GET'])]
    #[IsGranted(UserVoter::MANAGE, 'user')]
    public function show(User $user, #[CurrentUser] User $manager, FormChoices $choices, Privileges $privileges, TwoFactor $twoFactor): JsonResponse
    {
        $groups = $this->groups->idsOf($user);

        return new JsonResponse([
            ...self::details($user->details(), $this->settings),
            'groups' => $groups,
            'choices' => $choices->all($manager, $groups),
            'isSelf' => $user === $manager,
            'hasTwoFactor' => TwoFactorMode::Off !== $twoFactor->mode(),
            'privileges' => $privileges->of($user),
        ]);
    }

    #[Route(methods: ['POST'])]
    public function create(#[MapRequestPayload] UserDetails $details, #[MapRequestPayload] AccountForm $form, #[CurrentUser] User $manager, MailTemplates $templates, MailQueue $mails, Locales $locales, TranslatorInterface $translator): JsonResponse
    {
        $created = $this->accounts->create($form->login, $details, array_values(array_unique($form->groups)), $this->hash($form, $details), $manager);
        if ($form->sendsMail && '' !== $details->email) {
            $locale = $locales->orDefault($details->preferences->locale);
            $message = $templates->fill('creationcompte', $locale, [
                'identifiant' => $created->getUserIdentifier(),
                'nom' => $created->lastName(),
                'prenom' => $created->firstName(),
                'formnom' => $created->lastName(),
                'formprenom' => $created->firstName(),
                'formemail' => $created->email(),
                'motdepasse' => $details->isLocal ? $form->password : $translator->trans('mail_compte_mdp_externe', locale: $locale),
            ]);
            if (null !== $message) {
                $mails->add($message, [$created->email()]);
            }
        }

        return new JsonResponse(['login' => $created->getUserIdentifier()], 201);
    }

    #[Route('/{login:user}', methods: ['PUT'])]
    #[IsGranted(UserVoter::MANAGE, 'user')]
    public function update(User $user, #[MapRequestPayload] UserDetails $details, #[MapRequestPayload] AccountForm $form, #[CurrentUser] User $manager): JsonResponse
    {
        $this->accounts->update($user, $details, array_values(array_unique($form->groups)), $this->hash($form, $details), $manager);
        if ($form->resetsTwoFactor) {
            $this->accounts->resetTwoFactor($user);
        }

        return new JsonResponse(null, 204);
    }

    #[Route('/{login:user}', methods: ['DELETE'])]
    #[IsGranted(UserVoter::MANAGE, 'user')]
    public function delete(User $user, #[CurrentUser] User $manager): JsonResponse
    {
        if ($user === $manager) {
            throw new ApiProblem(403, 'norights');
        }
        $this->accounts->remove($user);

        return new JsonResponse(null, 204);
    }

    /** Les comptes sur lesquels cette personne n'a pas la main, dont le sien, sont ignorés. */
    #[Route('/bulk', methods: ['POST'], priority: 1)]
    public function bulk(#[MapRequestPayload] BulkChange $change, #[CurrentUser] User $manager): JsonResponse
    {
        $apply = match ($change->action) {
            BulkAction::Activate => fn (User $chosen) => $this->accounts->activate($chosen, true),
            BulkAction::Deactivate => fn (User $chosen) => $this->accounts->activate($chosen, false),
            BulkAction::Delete => $this->accounts->remove(...),
        };
        $chosen = array_filter(
            $this->users->findBy(['login' => $change->logins]),
            static fn (User $candidate): bool => $candidate !== $manager && $manager->canManage($candidate),
        );
        array_walk($chosen, static fn (User $candidate) => $apply($candidate));

        return new JsonResponse(['count' => \count($chosen)]);
    }

    /** Nul si aucun mot de passe n'est saisi, ou s'il est vérifié ailleurs. */
    private function hash(AccountForm $form, UserDetails $details): ?string
    {
        if ('' === $form->password || !$details->isLocal) {
            return null;
        }
        $this->passwords->check($form->password);

        return $this->hashers->getPasswordHasher(User::class)->hash($form->password);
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
