<?php

declare(strict_types=1);

namespace App\Contact\Api;

use App\Contact\ContactForm;
use App\Contact\ContactMessage;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\Shared\Text\StoredText;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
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
    public function send(Request $request, #[CurrentUser] ?User $user, ContactForm $form): JsonResponse
    {
        $payload = Payload::of($request);
        $message = new ContactMessage(trim($payload->string('replyTo')), trim($payload->string('subject')), trim($payload->string('message')));
        if ('' === $message->subject || '' === $message->text || false === filter_var($message->replyTo, \FILTER_VALIDATE_EMAIL)) {
            throw new ApiProblem(422, 'champ_obligatoire');
        }
        $recipient = $form->recipient($payload->string('target'), $payload->bool('isAccount'), $user)
            ?? throw new ApiProblem(422, "L'envoi de messages est impossible car l'adresse email du destinataire n'a pas été renseignée par l'administrateur.");
        if (!$form->send($message, $recipient, $user)) {
            throw new ApiProblem(503, "Votre message n'a pas pu être envoyé.");
        }

        return new JsonResponse(null, 204);
    }
}
