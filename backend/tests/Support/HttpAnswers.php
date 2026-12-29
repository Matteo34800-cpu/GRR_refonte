<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Symfony\Component\HttpClient\Response\MockResponse;

/** Remplace les autres sites : répond toujours la même chose, et retient ce qui a été demandé. */
final class HttpAnswers
{
    public string $body = '';
    public int $status = 200;
    /** @var list<string> */
    public array $urls = [];

    public function __invoke(string $method, string $url): MockResponse
    {
        $this->urls[] = $url;

        return new MockResponse($this->body, ['http_code' => $this->status]);
    }
}
