<?php

declare(strict_types=1);

namespace App\ExternalLogin\SingleSignOn;

use App\ExternalLogin\ExternalPerson;
use App\Settings\Settings;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Serveur CAS (Central Authentication Service), protocoles 1.0 à 3.0 et SAML 1.1. */
final readonly class CasServer
{
    private const CAS = 'http://www.yale.edu/tp/cas';
    private const VALIDATION_PAGES = ['CAS_VERSION_1_0' => 'validate', 'CAS_VERSION_2_0' => 'serviceValidate', 'CAS_VERSION_3_0' => 'p3/serviceValidate', 'SAML_VERSION_1_1' => 'samlValidate'];
    private const TIMEOUT = 10;

    public function __construct(private HttpClientInterface $http, private Settings $settings, private bool $checksCertificate)
    {
    }

    /** @param bool $isSilent revenir aussitôt, sans ticket, si la personne n'est pas déjà connectée au serveur CAS */
    public function loginUrl(string $service, bool $isSilent): string
    {
        return $this->url('login', [$this->isSaml() ? 'TARGET' : 'service' => $service] + ($isSilent ? ['gateway' => 'true'] : []));
    }

    /** @throws CasFailure si le ticket n'est pas valable ou si le serveur ne répond pas */
    public function identify(string $ticket, string $service): ExternalPerson
    {
        $page = self::VALIDATION_PAGES[$this->version()];
        $proxy = $this->settings->text('cas_proxy_server');
        $options = ['timeout' => self::TIMEOUT, 'max_redirects' => 0, 'verify_peer' => $this->checksCertificate, 'verify_host' => $this->checksCertificate]
            + ('' === $proxy ? [] : ['proxy' => "http://$proxy:".$this->settings->int('cas_proxy_port', 3128)]);
        try {
            $answer = $this->isSaml()
                ? $this->http->request('POST', $this->url($page, ['TARGET' => $service]), $options + ['headers' => ['Content-Type' => 'text/xml', 'SOAPAction' => 'http://www.oasis-open.org/committees/security'], 'body' => self::samlRequest($ticket)])->getContent()
                : $this->http->request('GET', $this->url($page, ['service' => $service, 'ticket' => $ticket]), $options)->getContent();
        } catch (ExceptionInterface $error) {
            throw new CasFailure($error->getMessage(), previous: $error);
        }

        return match ($this->version()) {
            'CAS_VERSION_1_0' => $this->readText($answer),
            'SAML_VERSION_1_1' => $this->readSaml($answer),
            default => $this->readXml($answer),
        };
    }

    /** Ticket dont le serveur CAS annonce la fin, quand la personne s'y déconnecte. */
    public static function endedTicket(string $logoutRequest): ?string
    {
        try {
            return self::value(self::xpath($logoutRequest), '//*[local-name()="SessionIndex"]') ?: null;
        } catch (CasFailure) {
            return null;
        }
    }

    private function readText(string $answer): ExternalPerson
    {
        $lines = explode("\n", $answer);

        return 'yes' === trim($lines[0]) && '' !== trim($lines[1] ?? '') ? new ExternalPerson(trim($lines[1])) : throw new CasFailure($answer);
    }

    private function readXml(string $answer): ExternalPerson
    {
        $xml = self::xpath($answer);
        $success = '/cas:serviceResponse/cas:authenticationSuccess';
        $login = self::value($xml, "$success/cas:user");
        if ('' === $login) {
            throw new CasFailure($answer);
        }

        // Certains serveurs n'entourent pas les attributs
        return $this->person($login, static fn (string $name): string => self::value($xml, "($success/cas:attributes/*[local-name()=\"$name\"] | $success/*[local-name()=\"$name\"])[1]"));
    }

    private function readSaml(string $answer): ExternalPerson
    {
        $xml = self::xpath($answer);
        $login = self::value($xml, '(//*[local-name()="AuthenticationStatement"]//*[local-name()="NameIdentifier"])[1]');
        if ('' === $login || !str_ends_with(self::value($xml, '(//*[local-name()="StatusCode"]/@Value)[1]'), 'Success')) {
            throw new CasFailure($answer);
        }

        return $this->person($login, static fn (string $name): string => self::value($xml, "(//*[local-name()=\"Attribute\"][@AttributeName=\"$name\"]/*[local-name()=\"AttributeValue\"])[1]"));
    }

    /** @param \Closure(string): string $attribute */
    private function person(string $login, \Closure $attribute): ExternalPerson
    {
        $read = function (string $setting) use ($attribute): string {
            $name = $this->settings->text($setting);

            return 1 === preg_match('/^[\w.:-]+$/', $name) ? $attribute($name) : '';
        };

        return new ExternalPerson($login, $read('cas_nom'), $read('cas_prenom'), $read('cas_mail'), $read('cas_language'), $read('cas_code_fonction'), $read('cas_libelle_fonction'));
    }

    /** Un type de document pourrait faire lire des fichiers du serveur : il est refusé. */
    private static function xpath(string $xml): \DOMXPath
    {
        $document = new \DOMDocument();
        if ('' === $xml || str_contains($xml, '<!DOCTYPE') || !@$document->loadXML($xml, \LIBXML_NONET)) {
            throw new CasFailure('Réponse illisible');
        }
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('cas', self::CAS);

        return $xpath;
    }

    private static function value(\DOMXPath $xml, string $path): string
    {
        $value = $xml->evaluate("string($path)");

        return \is_string($value) ? trim($value) : '';
    }

    private static function samlRequest(string $ticket): string
    {
        $id = '_'.bin2hex(random_bytes(16));
        $time = gmdate('Y-m-d\TH:i:s\Z');
        $ticket = htmlspecialchars($ticket, \ENT_XML1 | \ENT_QUOTES);

        return <<<XML
            <SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"><SOAP-ENV:Header/><SOAP-ENV:Body><samlp:Request xmlns:samlp="urn:oasis:names:tc:SAML:1.0:protocol" MajorVersion="1" MinorVersion="1" RequestID="$id" IssueInstant="$time"><samlp:AssertionArtifact>$ticket</samlp:AssertionArtifact></samlp:Request></SOAP-ENV:Body></SOAP-ENV:Envelope>
            XML;
    }

    /** @param array<string, string> $query */
    private function url(string $page, array $query): string
    {
        $path = trim($this->settings->text('cas_racine'), '/');

        return "https://{$this->settings->text('cas_serveur')}:{$this->settings->int('cas_port', 443)}/".('' === $path ? '' : "$path/")."$page?".http_build_query($query);
    }

    private function version(): string
    {
        $version = $this->settings->string('cas_version');

        return isset(self::VALIDATION_PAGES[$version]) ? $version : 'CAS_VERSION_2_0';
    }

    private function isSaml(): bool
    {
        return 'SAML_VERSION_1_1' === $this->version();
    }
}
