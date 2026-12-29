<?php

declare(strict_types=1);

namespace App\Maintenance\Api;

use App\Access\Group;
use App\Access\GroupRepository;
use App\Account\Accounts;
use App\Administration\AdminPage;
use App\Booking\BookingRepository;
use App\Maintenance\Cleaning;
use App\Maintenance\DatabaseTables;
use App\Maintenance\Restoration;
use App\Settings\Settings;
use App\User\User;
use App\User\UserRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Contenu de la base et suppressions en masse. */
#[Route('/api/admin/maintenance')]
#[IsGranted(AdminPage::DatabaseCleaning->value)]
final readonly class MaintenanceController
{
    #[Route(methods: ['GET'])]
    public function show(DatabaseTables $tables, GroupRepository $groups, Restoration $restoration): JsonResponse
    {
        return new JsonResponse([
            'tables' => $tables->counts(),
            'groups' => array_map(static fn (Group $group): array => ['id' => $group->id(), 'name' => $group->name()], $groups->byName()),
            'canRestore' => $restoration->isEnabled(),
        ]);
    }

    /** Accepte toutes les réservations qui attendent, sans prévenir personne. */
    #[Route('/accept-bookings', methods: ['POST'])]
    public function acceptBookings(BookingRepository $bookings): JsonResponse
    {
        $bookings->acceptAll();

        return new JsonResponse(null, 204);
    }

    #[Route('/cleaning', methods: ['POST'])]
    public function clean(#[MapRequestPayload] CleaningRequest $request, Cleaning $cleaning, Settings $settings): JsonResponse
    {
        $day = null === $request->before ? null : new \DateTimeImmutable($request->before, $settings->timezone());
        foreach ($request->data as $data) {
            null === $day ? $cleaning->all($data) : $cleaning->before($data, $day);
        }

        return new JsonResponse(null, 204);
    }

    /** Supprime les comptes d'un statut ou d'un groupe, jamais ceux des administrateurs ni le sien. */
    #[Route('/account-removal', methods: ['POST'])]
    public function removeAccounts(#[MapRequestPayload] AccountRemoval $removal, #[CurrentUser] User $user, UserRepository $users, GroupRepository $groups, Accounts $accounts): JsonResponse
    {
        $group = null === $removal->group ? null : $groups->find($removal->group);
        $members = null === $group ? [] : $groups->members($group);
        foreach ($users->findAll() as $account) {
            $isChosen = \in_array($account->status(), $removal->statuses, true) || \in_array($account->getUserIdentifier(), $members, true);
            if ($isChosen && !$account->isAdministrator() && $account !== $user) {
                $accounts->remove($account);
            }
        }

        return new JsonResponse(null, 204);
    }
}
