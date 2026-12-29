<?php

declare(strict_types=1);

namespace App\Tests\Shared;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

final class HtmlSanitizerTest extends KernelTestCase
{
    #[DataProvider('texts')]
    public function testKeepsLayoutButNoScript(string $html, string $expected): void
    {
        self::assertSame($expected, self::getContainer()->get(HtmlSanitizerInterface::class)->sanitize($html));
    }

    /** @return iterable<string, array{string, string}> */
    public static function texts(): iterable
    {
        yield 'mise en forme' => ['<p style="text-align: center; font-size: 20px" class="lead">a</p>', '<p style="text-align: center; font-size: 20px" class="lead">a</p>'];
        yield 'style dangereux' => ['<p style="position: fixed; background: url(//x); color: red">a</p>', '<p style="color: red">a</p>'];
        yield 'seulement un style dangereux' => ['<p style="position: fixed">a</p>', '<p>a</p>'];
        yield 'lien interne' => ['<a href="/page?page=cgu">a</a>', '<a href="/page?page&#61;cgu">a</a>'];
        yield 'script' => ['<p onclick="x()">a<script>x()</script></p><a href="javascript:x()">b</a>', '<p>a</p><a>b</a>'];
        yield 'vidéo' => ['<iframe src="//www.youtube.com/embed/abc-1" width="640"></iframe>', '<iframe src="//www.youtube.com/embed/abc-1" width="640"></iframe>'];
        yield 'autre cadre' => ['<iframe src="https://example.org/embed/"></iframe>', '<iframe></iframe>'];
    }
}
