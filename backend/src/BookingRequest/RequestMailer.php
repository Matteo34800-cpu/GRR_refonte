<?php

declare(strict_types=1);

namespace App\BookingRequest;

use App\Booking\BookingTime;
use App\Localization\Locales;
use App\Mail\MailQueue;
use App\Mail\MailTemplates;
use App\Settings\Settings;

final readonly class RequestMailer
{
    public function __construct(private MailTemplates $templates, private MailQueue $queue, private BookingTime $time, private Settings $settings, private Locales $locales)
    {
    }

    /** Prévient la personne chargée des demandes et, si le réglage le demande, confirme au demandeur. */
    public function announce(BookingRequest $request, string $locale): void
    {
        $email = $request->requester()->email;
        $this->send('demanderesa', $request, explode(';', $this->settings->string('mail_destinataire')), $locale, $email);
        if ($this->settings->bool('mail_user_destinataire')) {
            $this->send('demanderesa', $request, [$email], $locale, $email);
        }
    }

    /** La langue du demandeur n'est pas connue : celle du site est utilisée. */
    public function announceDecision(BookingRequest $request): void
    {
        $this->send(0 === $request->bookingId() ? 'demanderesa3' : 'demanderesa2', $request, [$request->requester()->email], $this->locales->default());
    }

    /** @param list<string> $recipients */
    private function send(string $template, BookingRequest $request, array $recipients, string $locale, ?string $sender = null): void
    {
        $recipients = array_values(array_filter(array_map(trim(...), $recipients)));
        $requester = $request->requester();
        $message = $this->templates->fill($template, $locale, [
            'formnom' => $requester->lastName,
            'formprenom' => $requester->firstName,
            'formemail' => $requester->email,
            'formtelephone' => $requester->phone,
            'resadescription' => $request->subject(),
            'domaine' => $request->room()->area()->name(),
            'ressource' => $request->room()->name(),
            'resadatedebut' => $this->time->local($request->start())->format('d/m/Y H:i'),
            'resadatefin' => $this->time->local($request->end())->format('d/m/Y H:i'),
            'decisionmotif' => $request->reason() ?: '-',
        ]);
        if (null !== $message && [] !== $recipients) {
            $this->queue->add($message, $recipients, $sender);
        }
    }
}
