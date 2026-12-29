<?php

declare(strict_types=1);

namespace App\ExternalLogin\Mailbox;

/** Demande à un serveur IMAP ou POP3 si un mot de passe est le bon, sans toucher aux messages. */
class MailboxServer
{
    private const TIMEOUT = 10;
    private const MAX_LINES = 200;

    /**
     * @return bool faux si le serveur refuse l'identifiant ou le mot de passe
     *
     * @throws MailboxFailure si le serveur ne répond pas comme prévu
     */
    public function accepts(MailboxAccess $access, string $login, #[\SensitiveParameter] string $password): bool
    {
        // Un retour à la ligne ajouterait une commande
        if ('' === $login || '' === $password || 1 === preg_match('/[\r\n\0]/', $login.$password)) {
            return false;
        }
        $context = stream_context_create(['ssl' => ['verify_peer' => $access->checksCertificate, 'verify_peer_name' => $access->checksCertificate, 'peer_name' => trim($access->address, '[]')]]);
        $stream = @stream_socket_client(($access->usesSsl ? 'ssl' : 'tcp')."://{$access->address}:{$access->port}", $code, $message, self::TIMEOUT, \STREAM_CLIENT_CONNECT, $context);
        if (false === $stream) {
            throw new MailboxFailure($message ?: 'Connexion impossible');
        }
        stream_set_timeout($stream, self::TIMEOUT);
        try {
            return $access->isPop ? $this->pop($stream, $access, $login, $password) : $this->imap($stream, $access, $login, $password);
        } finally {
            fclose($stream);
        }
    }

    /** @param resource $stream */
    private function imap($stream, MailboxAccess $access, string $login, #[\SensitiveParameter] string $password): bool
    {
        $greeting = $this->line($stream);
        if (!str_starts_with($greeting, '* OK')) {
            throw new MailboxFailure($greeting);
        }
        if ($this->shouldEncrypt($access, fn (): bool => str_contains($this->imapCommand($stream, 'G1', 'CAPABILITY'), 'STARTTLS'))) {
            if (!str_contains($this->imapCommand($stream, 'G2', 'STARTTLS'), 'G2 OK')) {
                throw new MailboxFailure('STARTTLS refusé');
            }
            $this->encrypt($stream);
        }
        $quote = static fn (string $text): string => '"'.addcslashes($text, '"\\').'"';

        return str_contains($this->imapCommand($stream, 'G3', "LOGIN {$quote($login)} {$quote($password)}"), 'G3 OK');
    }

    /** @param resource $stream */
    private function imapCommand($stream, string $tag, #[\SensitiveParameter] string $command): string
    {
        return $this->send($stream, "$tag $command", static fn (string $line): bool => str_starts_with($line, "$tag "));
    }

    /** @param resource $stream */
    private function pop($stream, MailboxAccess $access, string $login, #[\SensitiveParameter] string $password): bool
    {
        $isAnswer = static fn (string $line): bool => str_starts_with($line, '+OK') || str_starts_with($line, '-ERR');
        $greeting = $this->line($stream);
        if (!str_starts_with($greeting, '+OK')) {
            throw new MailboxFailure($greeting);
        }
        $offersTls = fn (): bool => str_contains($this->send($stream, 'CAPA', static fn (string $line): bool => '.' === $line || str_starts_with($line, '-ERR')), 'STLS');
        if ($this->shouldEncrypt($access, $offersTls)) {
            if (!str_starts_with($this->send($stream, 'STLS', $isAnswer), '+OK')) {
                throw new MailboxFailure('STLS refusé');
            }
            $this->encrypt($stream);
        }

        return str_starts_with($this->send($stream, "USER $login", $isAnswer), '+OK') && str_starts_with($this->send($stream, "PASS $password", $isAnswer), '+OK');
    }

    /** @param \Closure(): bool $isOffered */
    private function shouldEncrypt(MailboxAccess $access, \Closure $isOffered): bool
    {
        return !$access->usesSsl && false !== $access->usesTls && (true === $access->usesTls || $isOffered());
    }

    /** @param resource $stream */
    private function encrypt($stream): void
    {
        if (true !== @stream_socket_enable_crypto($stream, true, \STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            throw new MailboxFailure('Le chiffrement TLS a échoué');
        }
    }

    /**
     * @param resource               $stream
     * @param \Closure(string): bool $isLast
     */
    private function send($stream, #[\SensitiveParameter] string $command, \Closure $isLast): string
    {
        fwrite($stream, "$command\r\n");
        $answer = '';
        for ($count = 0; $count < self::MAX_LINES; ++$count) {
            $line = $this->line($stream);
            $answer .= "$line\n";
            if ($isLast($line)) {
                return $answer;
            }
        }
        throw new MailboxFailure('Réponse trop longue');
    }

    /** @param resource $stream */
    private function line($stream): string
    {
        $line = fgets($stream, 8192);

        return false === $line ? throw new MailboxFailure('Le serveur ne répond plus') : rtrim($line, "\r\n");
    }
}
