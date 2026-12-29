<?php

declare(strict_types=1);

namespace App\Contact;

use App\Access\UserAccessLoader;
use App\Localization\Locales;
use App\Mail\HtmlValue;
use App\Mail\Mailer;
use App\Mail\MailMessage;
use App\Settings\Settings;
use App\Shared\Text\StoredText;
use App\User\PersonPresenter;
use App\User\User;
use App\User\UserRepository;
use Symfony\Contracts\Translation\TranslatorInterface;

/** Permet d'écrire à quelqu'un sans montrer son adresse. */
final readonly class ContactForm
{
    private const ADMINISTRATOR = 'contact_administrateur';
    private const SUPPORT = 'contact_support';

    public function __construct(
        private Settings $settings,
        private UserRepository $users,
        private UserAccessLoader $accessLoader,
        private PersonPresenter $people,
        private Mailer $mailer,
        private Locales $locales,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param string $target identifiant d'un compte, ou nom d'un des contacts du site
     *
     * @return string|null null si cette personne ne peut pas lui écrire
     */
    public function recipient(string $target, bool $isAccount, ?User $sender): ?string
    {
        $email = match (true) {
            $isAccount => $this->accountEmail($target, $sender),
            self::ADMINISTRATOR === $target => $this->settings->string('webmaster_email'),
            self::SUPPORT === $target => $this->settings->string('technical_support_email'),
            default => '',
        };

        return '' === $email ? null : $email;
    }

    /** @return bool faux si le mail n'a pas pu partir */
    public function send(ContactMessage $message, string $recipient, ?User $sender): bool
    {
        $locale = $sender?->locale() ?: $this->locales->default();
        $t = fn (string $key): string => $this->translator->trans($key, locale: $locale);
        $lines = [];
        if (null !== $sender) {
            $lines[] = 'Nom et prénom du demandeur : '.$sender->fullName();
            if ('' !== $sender->email()) {
                $lines[] = 'Email du demandeur : '.$sender->email();
            }
            $lines[] = $t('statut').$t('deux_points').$sender->status()->value;
        }
        $lines[] = $t('company').$t('deux_points').StoredText::decode($this->settings->string('company'));
        $lines[] = $t('email').$t('deux_points').$message->replyTo;
        $html = HtmlValue::of(implode("\n", [...$lines, '', $message->message]));
        $subject = trim((string) preg_replace('/\s+/', ' ', "{$t('subject_mail1')} - $message->subject"));

        return $this->mailer->send(new MailMessage('contact', $locale, $subject, $html), [$recipient], $message->replyTo);
    }

    /** Vide si les réglages ne permettent pas à cette personne de lui écrire. */
    private function accountEmail(string $login, ?User $sender): string
    {
        $level = $this->accessLoader->load($sender)->highestLevel();
        if (null === $this->people->account($login, $level)['contactUrl']) {
            return '';
        }

        return $this->users->findOneBy(['login' => $login])?->email() ?? '';
    }
}
