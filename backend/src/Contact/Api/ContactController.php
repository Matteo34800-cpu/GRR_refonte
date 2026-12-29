<?php

declare(strict_types=1);

namespace App\Contact\Api;

use App\Contact\ContactForm;
use App\Contact\ContactMessage;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Text\StoredText;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Ouvert à tous : on peut écrire à l'administrateur sans avoir de compte. */
#[Route('/api/contact')]
final readonly class ContactController
{
    #[Route(methods: ['GET'])]
    public function show(#[CurrentUser] ?User $user, Settings $settings): JsonResponse
    {
        return new JsonResponse([
            'webmasterName' => StoredText::decode($settings->string('webmaster_name')),
            'sender' => null === $user ? null : ['name' => $user->fullName(), 'email' => $user->email()],
        ]);
    }

    #[Route(methods: ['POST'])]
    public function send(#[MapRequestPayload] ContactMessage $message, #[CurrentUser] ?User $user, ContactForm $form): JsonResponse
    {
        $recipient = $form->recipient($message->target, $message->isAccount, $user)
            ?? throw new ApiProblem(422, "L'envoi de messages est impossible car l'adresse email du destinataire n'a pas été renseignée par l'administrateur.");
        if (!$form->send($message, $recipient, $user)) {
            throw new ApiProblem(503, "Votre message n'a pas pu être envoyé.");
        }

        return new JsonResponse(null, 204);
    }
}
