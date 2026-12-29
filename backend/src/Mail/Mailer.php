<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\Settings;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Exception\RfcComplianceException;
use Symfony\Contracts\Translation\TranslatorInterface;

/** Envoie les mails de l'application et les note dans son journal. */
final readonly class Mailer
{
    private const SENDER_NAME = 'GRR';

    public function __construct(
        private TransportInterface $transport,
        private MailTemplates $templates,
        private Unsubscription $unsubscription,
        private MailLog $log,
        private Settings $settings,
        private TranslatorInterface $translator,
        private string $imposedSender,
    ) {
    }

    /**
     * @param list<string> $recipients
     * @param string|null  $sender     personne à qui répondre ; le site si elle est inconnue
     *
     * @return bool faux si l'envoi est désactivé ou si un serveur l'a refusé
     */
    public function send(MailMessage $message, array $recipients, ?string $sender = null, ?LoggedBooking $booking = null): bool
    {
        return $this->settings->mailEnabled() && [] === $this->attempt($message, $recipients, $sender, $booking);
    }

    /**
     * Envoie sans vérifier que l'envoi est activé.
     *
     * @param list<string> $recipients
     *
     * @return list<string> erreurs du serveur de mail
     */
    public function attempt(MailMessage $message, array $recipients, ?string $sender = null, ?LoggedBooking $booking = null): array
    {
        $errors = [];
        foreach ($this->deliveries($message, $recipients) as ['to' => $to, 'html' => $html]) {
            $error = $this->deliver($message->subject, $html, $to, $sender);
            $this->log->add($message, $this->from($sender), $to, $html, $booking, $error);
            $errors[] = $error;
        }

        return array_values(array_unique(array_filter($errors)));
    }

    /**
     * Un seul envoi pour tous, ou un par personne quand le mail contient un lien de désinscription, qui est personnel.
     *
     * @param list<string> $recipients
     *
     * @return list<array{to: non-empty-list<string>, html: string}>
     */
    private function deliveries(MailMessage $message, array $recipients): array
    {
        $canUnsubscribe = Unsubscription::appliesTo($message->template);
        $unique = [];
        foreach (array_filter(array_map(trim(...), $recipients)) as $email) {
            $unique[strtolower($email)] = $email;
        }
        $deliveries = [];
        foreach ($unique as $email) {
            if ($canUnsubscribe && $this->unsubscription->isUnsubscribed($email)) {
                continue;
            }
            $html = $this->templates->frame($message, new HtmlValue($canUnsubscribe ? $this->unsubscribeLink($email, $message->locale) : ''));
            $deliveries[$html]['to'][] = $email;
            $deliveries[$html]['html'] = $html;
        }

        return array_values($deliveries);
    }

    /**
     * @param non-empty-list<string> $to
     *
     * @return string erreur, vide si le mail est parti
     */
    private function deliver(string $subject, string $html, array $to, ?string $sender): string
    {
        try {
            $from = $this->from($sender);
            $email = (new Email())
                ->from(new Address($from, self::SENDER_NAME))
                ->replyTo(new Address($sender ?: $from))
                ->subject($subject)
                ->html($html)
                ->text(html_entity_decode(strip_tags((string) preg_replace('~<br\s*/?>|</p>|<hr>~i', "\n", $html)), \ENT_QUOTES));
            // Avec ce réglage, les destinataires ne voient pas les adresses des autres
            $isHidden = $this->settings->bool('grr_mail_Bcc') && \count($to) > 1;
            $isHidden ? $email->to($from)->bcc(...$to) : $email->to(...$to);
            $this->transport->send($email);
        } catch (TransportExceptionInterface|RfcComplianceException $error) {
            return $error->getMessage();
        }

        return '';
    }

    private function from(?string $sender): string
    {
        $configured = 'smtp' === $this->settings->string('grr_mail_method')
            ? $this->settings->string('grr_mail_from')
            : ($this->imposedSender ?: $this->settings->string('mail_serveur_from'));

        return $configured ?: $sender ?: $this->settings->string('webmaster_email');
    }

    private function unsubscribeLink(string $email, string $locale): string
    {
        $url = $this->unsubscription->url($email);

        return null === $url ? '' : \sprintf('<a href="%s">%s</a>', htmlspecialchars($url), htmlspecialchars($this->translator->trans('desinscription_lien', locale: $locale)));
    }
}
