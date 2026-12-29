<?php

declare(strict_types=1);

namespace App\Shared\Captcha;

use Gregwar\Captcha\CaptchaBuilder;
use Gregwar\Captcha\PhraseBuilder;
use Symfony\Component\HttpFoundation\RequestStack;

/** Texte à recopier depuis une image, pour décourager les robots. Il ne sert qu'une fois. */
final readonly class Captcha
{
    private const SESSION_KEY = 'captcha';

    public function __construct(private RequestStack $requests)
    {
    }

    /** @return string image JPEG d'un nouveau texte */
    public function draw(): string
    {
        $builder = new CaptchaBuilder();
        $this->requests->getSession()->set(self::SESSION_KEY, $builder->getPhrase());

        return $builder->build()->get();
    }

    public function isSolvedBy(string $answer): bool
    {
        $phrase = $this->requests->getSession()->remove(self::SESSION_KEY);

        return \is_string($phrase) && PhraseBuilder::comparePhrases($phrase, $answer);
    }
}
