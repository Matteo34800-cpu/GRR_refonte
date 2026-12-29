<?php

declare(strict_types=1);

namespace App\Administration;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Nouvelles et dernière version publiées sur grr.devome.com. Sans réponse, l'administration s'en passe. */
final readonly class GrrWebsite
{
    public const INSTALLED_VERSION = '5.0.0a';
    /** Numéro de la structure de la base que cette version attend. */
    public const DATABASE_VERSION = '0500000';

    private const URL = 'https://grr.devome.com/API/';
    private const NEWS_FEED = 'Hkq45qzeuy74cw54sdf7';
    private const TIMEOUT = 2;
    private const CACHE_SECONDS = 3600;
    /** Le site muet n'est pas interrogé à chaque affichage. */
    private const FAILURE_CACHE_SECONDS = 300;

    public function __construct(
        private HttpClientInterface $httpClient,
        private CacheInterface $cache,
        private HtmlSanitizerInterface $sanitizer,
        private bool $isEnabled,
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->isEnabled;
    }

    /** @return string HTML nettoyé, vide sans réponse */
    public function news(): string
    {
        return $this->sanitizer->sanitize($this->read('information.php?flux='.self::NEWS_FEED));
    }

    /** @return string|null null si elle est inconnue */
    public function latestVersion(): ?string
    {
        $release = json_decode($this->read('majgrr.php'), true);
        $tag = \is_array($release) ? $release['tag_name'] ?? null : null;

        return \is_string($tag) ? ltrim($tag, 'v') : null;
    }

    private function read(string $page): string
    {
        if (!$this->isEnabled) {
            return '';
        }

        return $this->cache->get('grr-website-'.md5($page), function (ItemInterface $item) use ($page): string {
            try {
                $content = $this->httpClient->request('GET', self::URL.$page, ['timeout' => self::TIMEOUT, 'max_duration' => self::TIMEOUT])->getContent();
                $item->expiresAfter(self::CACHE_SECONDS);

                return $content;
            } catch (ExceptionInterface) {
                $item->expiresAfter(self::FAILURE_CACHE_SECONDS);

                return '';
            }
        });
    }
}
