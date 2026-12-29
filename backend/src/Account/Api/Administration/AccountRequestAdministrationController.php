<?php

declare(strict_types=1);

namespace App\Account\Api\Administration;

use App\Account\AccountRequest;
use App\Account\AccountRequests;
use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use App\User\UserStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Demandes de création de compte en attente. */
#[Route('/api/admin/account-requests')]
final readonly class AccountRequestAdministrationController
{
    /** Une demande ne peut pas donner un compte de gestionnaire. */
    private const STATUSES = [UserStatus::Visitor, UserStatus::User];

    public function __construct(private AdminGuard $guard, private AccountRequests $requests, private EntityManagerInterface $entityManager, private Settings $settings)
    {
    }

    #[Route(methods: ['GET'])]
    public function list(#[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::AccountRequests, $user);

        return new JsonResponse([
            'defaultStatus' => (2 === $this->settings->int('fct_crea_cpt_statut') ? UserStatus::User : UserStatus::Visitor)->value,
            'requests' => array_map(fn (AccountRequest $request): array => [
                'id' => $request->id(),
                'suggestedLogin' => $this->requests->suggestedLogin($request),
                'lastName' => $request->lastName(),
                'firstName' => $request->firstName(),
                'email' => $request->email(),
                'phone' => $request->phone(),
                'comment' => $request->comment(),
                'receivedOn' => $request->receivedOn()->format('Y-m-d'),
            ], $this->requests->pending()),
        ]);
    }

    #[Route('/{id}/accept', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    public function accept(int $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $manager = $this->manager($user);
        $payload = Payload::of($request);
        $status = UserStatus::tryFrom($payload->string('status'));
        if (!\in_array($status, self::STATUSES, true)) {
            throw new ApiProblem(422, 'erreur_choix_statut');
        }
        $this->requests->accept($this->find($id), $payload->string('login'), $status, $manager);

        return new JsonResponse(null, 204);
    }

    #[Route('/{id}/refuse', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    public function refuse(int $id, #[CurrentUser] ?User $user): JsonResponse
    {
        $manager = $this->manager($user);
        $this->requests->refuse($this->find($id), $manager);

        return new JsonResponse(null, 204);
    }

    private function manager(?User $user): User
    {
        $this->guard->open(AdminPage::AccountRequests, $user);

        return $user ?? throw new ApiProblem(403, 'norights');
    }

    private function find(int $id): AccountRequest
    {
        $request = $this->entityManager->find(AccountRequest::class, $id);

        return true === $request?->isPending() ? $request : throw new ApiProblem(404, 'admin_msg_demande_introuvable');
    }
}
