<?php

declare(strict_types=1);

// Faux serveur IMAP et POP3 : accepte BOB@LYCEE.FR avec le mot de passe « se"cret ». Écrit son port, puis répond à une connexion.
$server = stream_socket_server('tcp://127.0.0.1:0') ?: exit(1);
echo parse_url('tcp://'.(string) stream_socket_get_name($server, false), \PHP_URL_PORT), "\n";
$isPop = 'pop' === ($argv[1] ?? '');
$client = stream_socket_accept($server, 10) ?: exit(1);
fwrite($client, $isPop ? "+OK prêt\r\n" : "* OK prêt\r\n");
$login = '';
while (false !== $line = fgets($client)) {
    $line = rtrim($line);
    fwrite($client, match (true) {
        'CAPA' === $line => "+OK\r\nUSER\r\n.\r\n",
        str_starts_with($line, 'USER ') => "+OK\r\n",
        str_starts_with($line, 'PASS ') => 'PASS se"cret' === $line ? "+OK\r\n" : "-ERR\r\n",
        'G1 CAPABILITY' === $line => "* CAPABILITY IMAP4rev1\r\nG1 OK\r\n",
        'G3 LOGIN "bob@lycee.fr" "se\"cret"' === $line => "* OK bonjour\r\nG3 OK\r\n",
        default => "G3 NO\r\n",
    });
}
