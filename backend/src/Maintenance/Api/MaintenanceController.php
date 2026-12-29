<?php

declare(strict_types=1);

namespace App\Maintenance\Api;

use App\Access\Group;
use App\Access\GroupRepository;
use App\Account\Accounts;
use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Booking\BookingRepository;
use App\Maintenance\CleanableData;
use App\Maintenance\Cleaning;
use App\Maintenance\DatabaseTables;
use App\Maintenance\Restoration;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use App\User\UserRepository;
use App\User\UserStatus;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Contenu de la base et suppressions en masse. */
#[Route('/api/admin/maintenance')]
final readonly class MaintenanceController
{
    /** Comptes que l'on peut supprimer tous à la fois. */
    private const REMOVABLE_STATUSES = [UserStatus::Visitor, UserStatus::User];

    public function __construct(private AdminGuard $guard)
    {
    }

    #[Route(methods: ['GET'])]
    public function show(#[CurrentUser] ?User $user, DatabaseTables $tables, GroupRepository $groups, Restoration $restoration): JsonResponse
    {
        $this->guard->open(AdminPage::DatabaseCleaning, $user);

        return new JsonResponse([
            'tables' => $tables->counts(),
            'groups' => array_map(static fn (Group $group): array => ['id' => $group->id(), 'name' => $group->name()], $groups->byName()),
            'canRestore' => $restoration->isEnabled(),
        ]);
    }

    /** Accepte toutes les réservations qui attendent, sans prévenir personne. */
    #[Route('/accept-bookings', methods: ['POST'])]
    public function acceptBookings(#[CurrentUser] ?User $user, BookingRepository $bookings): JsonResponse
    {
        $this->guard->open(AdminPage::DatabaseCleaning, $user);
        $bookings->acceptAll();

        return new JsonResponse(null, 204);
    }

    /** « before » : seulement ce qui précède ce jour. */
    #[Route('/cleaning', methods: ['POST'])]
    public function clean(Request $request, #[CurrentUser] ?User $user, Cleaning $cleaning, Settings $settings): JsonResponse
    {
        $this->guard->open(AdminPage::DatabaseCleaning, $user);
        $payload = Payload::of($request);
        $chosen = array_map(static fn (string $name): CleanableData => CleanableData::tryFrom($name) ?? throw new ApiProblem(422, 'invalid_parameters'), $payload->strings('data'));
        $day = null;
        if ($payload->has('before')) {
            $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $payload->string('before'), $settings->timezone());
            if (false === $day || $day->format('Y-m-d') !== $payload->string('before')) {
                throw new ApiProblem(422, 'admin_nettoyage_date_invalide');
            }
            if ([] !== array_filter($chosen, static fn (CleanableData $data): bool => !$data->isDated())) {
                throw new ApiProblem(422, 'invalid_parameters');
            }
        }
        foreach ($chosen as $data) {
            null === $day ? $cleaning->all($data) : $cleaning->before($data, $day);
        }

        return new JsonResponse(null, 204);
    }

    /** Supprime les comptes d'un statut ou d'un groupe, jamais ceux des administrateurs ni le sien. */
    #[Route('/account-removal', methods: ['POST'])]
    public function removeAccounts(Request $request, #[CurrentUser] ?User $user, UserRepository $users, GroupRepository $groups, Accounts $accounts): JsonResponse
    {
        $this->guard->open(AdminPage::DatabaseCleaning, $user);
        $payload = Payload::of($request);
        $statuses = array_filter(self::REMOVABLE_STATUSES, static fn (UserStatus $status): bool => \in_array($status->value, $payload->strings('statuses'), true));
        $group = $groups->find($payload->optionalInt('group') ?? 0);
        $members = null === $group ? [] : $groups->members($group);
        foreach ($users->findAll() as $account) {
            $isChosen = \in_array($account->status(), $statuses, true) || \in_array($account->getUserIdentifier(), $members, true);
            if ($isChosen && !$account->isAdministrator() && $account !== $user) {
                $accounts->remove($account);
            }
        }

        return new JsonResponse(null, 204);
    }
}
