<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\Settings;
use App\Shared\Security\SecretCipher;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\NativeTransportFactory;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;

/** Serveur de mail choisi par l'administrateur : un serveur SMTP, ou celui de la machine. */
final class ConfiguredTransport implements TransportInterface
{
    /** Une seule connexion pour tous les mails d'une même requête. */
    private ?TransportInterface $transport = null;

    public function __construct(private readonly Settings $settings, private readonly SecretCipher $cipher)
    {
    }

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        $this->transport ??= 'smtp' === $this->settings->string('grr_mail_method')
            ? $this->smtp()
            : (new NativeTransportFactory())->create(new Dsn('native', 'default'));

        return $this->transport->send($message, $envelope);
    }

    public function __toString(): string
    {
        return 'grr://settings';
    }

    private function smtp(): EsmtpTransport
    {
        $security = $this->settings->string('smtp_secure');
        $smtp = new EsmtpTransport($this->settings->string('grr_mail_smtp'), $this->settings->int('smtp_port', 25), 'ssl' === $security);
        $smtp->setRequireTls('tls' === $security);
        $stream = $smtp->getStream();
        if ($stream instanceof SocketStream) {
            $stream->setStreamOptions(['ssl' => [
                'verify_peer' => $this->isOn('smtp_verify_peer'),
                'verify_peer_name' => $this->isOn('smtp_verify_peer_name'),
                'allow_self_signed' => $this->isOn('smtp_allow_self_signed'),
                'verify_depth' => $this->settings->int('smtp_verify_depth', 3),
            ]]);
        }
        $username = $this->settings->string('grr_mail_Username');
        if ('' !== $username) {
            $smtp->setUsername($username);
            $smtp->setPassword($this->cipher->decrypt($this->settings->string('grr_mail_Password')));
        }

        return $smtp;
    }

    /** Ces réglages sont enregistrés « true » ou « false », ou encore « 1 » ou « 0 ». */
    private function isOn(string $setting): bool
    {
        return filter_var($this->settings->string($setting), \FILTER_VALIDATE_BOOL);
    }
}
