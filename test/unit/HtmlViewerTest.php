<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\HtmlViewer;
use Horde\Mime\Viewer\Driver\HtmlViewerOptions;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\Support\HordeHtmlSanitizer;
use Horde\Mime\Viewer\Support\HordeHttpUriFactory;
use Horde\Mime\Viewer\Support\HordeTextFilter;
use Horde\Mime\Viewer\Support\IdentityExternalLinkRewriter;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(HtmlViewer::class, 'render')]
class HtmlViewerTest extends TestCase
{
    public function testRemovesActiveContentAndUnsafeLinks(): void
    {
        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'text/html; charset=UTF-8'),
            body: '<script>alert(1)</script><a href="javascript:alert(2)">bad</a><p>safe</p>',
        );
        $viewer = $this->createViewer();

        $result = $viewer->render(new RenderRequest($part, RenderMode::Inline));

        self::assertStringNotContainsString('<script', $result->parts['1']->data);
        self::assertStringNotContainsString('javascript:', $result->parts['1']->data);
        self::assertStringContainsString('safe', $result->parts['1']->data);
    }

    public function testRewritesExternalUrlsAndFlagsMismatchedDisplayedHost(): void
    {
        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'text/html; charset=UTF-8'),
            body: '<a href="https://attacker.example.org/path">https://trusted.example.com</a>',
        );
        $viewer = $this->createViewer();
        $request = new RenderRequest(
            $part,
            RenderMode::Inline,
            options: new HtmlViewerOptions(checkPhishing: true),
        );

        $result = $viewer->render($request);

        self::assertStringContainsString('https://attacker.example.org/path', $result->parts['1']->data);
        self::assertStringContainsString('background:#e81222', $result->parts['1']->data);
        self::assertCount(1, $result->parts['1']->status);
    }

    public function testFullModeReturnsAnHtmlDocument(): void
    {
        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'text/html; charset=UTF-8'),
            body: '<p>hello</p>',
        );

        $result = $this->createViewer()->render(new RenderRequest($part, RenderMode::Full));

        self::assertStringContainsString('<html', $result->parts['1']->data);
        self::assertStringContainsString('hello', $result->parts['1']->data);
    }

    public function testFullModeKeepsStyleBlocksAndStyleAttributes(): void
    {
        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'text/html; charset=UTF-8'),
            body: '<html><head><style>p{color:red}</style></head><body><p style="font-weight:bold">styled</p></body></html>',
        );

        $result = $this->createViewer()->render(new RenderRequest($part, RenderMode::Full));

        self::assertStringContainsString('<style', $result->parts['1']->data);
        self::assertStringContainsString('font-weight:bold', $result->parts['1']->data);
    }

    public function testInlineModeKeepsStyleAttributesButDropsStyleBlocks(): void
    {
        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'text/html; charset=UTF-8'),
            body: '<html><head><style>p{color:red}</style></head><body><p style="font-weight:bold">styled</p></body></html>',
        );

        $result = $this->createViewer()->render(new RenderRequest($part, RenderMode::Inline));

        self::assertStringNotContainsString('<style', $result->parts['1']->data);
        self::assertStringContainsString('font-weight:bold', $result->parts['1']->data);
    }

    public function testNoPrefetchOptionEmitsDnsPrefetchControlMeta(): void
    {
        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'text/html; charset=UTF-8'),
            body: '<p>hello</p>',
        );
        $request = new RenderRequest(
            $part,
            RenderMode::Full,
            options: new HtmlViewerOptions(noPrefetch: true),
        );

        $result = $this->createViewer()->render($request);

        self::assertStringContainsString('http-equiv="x-dns-prefetch-control"', $result->parts['1']->data);
        self::assertStringContainsString('content="off"', $result->parts['1']->data);
    }

    private function createViewer(): HtmlViewer
    {
        return new HtmlViewer(
            new HordeHtmlSanitizer(new HordeTextFilter()),
            new HordeHttpUriFactory(),
            new IdentityExternalLinkRewriter(),
        );
    }
}
