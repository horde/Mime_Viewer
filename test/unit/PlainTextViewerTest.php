<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\PlainTextFormatter;
use Horde\Mime\Viewer\Driver\PlainTextViewer;
use Horde\Mime\Viewer\Support\HordeCharsetConverter;
use Horde\Mime\Viewer\Support\HordeTextFilter;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\Registry\DriverRegistryBuilder;
use Horde\Mime\Viewer\Viewer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PlainTextFormatter::class)]
#[CoversClass(PlainTextViewer::class)]
class PlainTextViewerTest extends TestCase
{
    public function testFullRenderEscapesMarkupAndWrapsDocument(): void
    {
        $headers = (new HeaderCollection())->withRaw('Content-Type', 'text/plain; charset=UTF-8');
        $part = new Part(headers: $headers, body: '<script>alert(1)</script>');
        $viewer = new PlainTextViewer(new PlainTextFormatter(
            new HordeCharsetConverter(),
            new HordeTextFilter(),
        ));

        $result = $viewer->render(new RenderRequest($part, RenderMode::Full));

        self::assertStringStartsWith('<html><body><tt>', $result->parts['1']->data);
        self::assertStringContainsString('&lt;script&gt;', $result->parts['1']->data);
        self::assertStringNotContainsString('<script>', $result->parts['1']->data);
        self::assertSame('text/html; charset=UTF-8', $result->parts['1']->mediaType);
    }

    public function testInlineRenderReturnsAnHtmlFragment(): void
    {
        $headers = (new HeaderCollection())->withRaw('Content-Type', 'text/plain; charset=UTF-8');
        $part = new Part(headers: $headers, body: 'hello');
        $viewer = new PlainTextViewer(new PlainTextFormatter(
            new HordeCharsetConverter(),
            new HordeTextFilter(),
        ));

        $result = $viewer->render(new RenderRequest($part, RenderMode::Inline));

        self::assertStringNotContainsString('<html>', $result->parts['1']->data);
        self::assertStringContainsString('hello', $result->parts['1']->data);
    }

    public function testAttachmentCannotBeRenderedInline(): void
    {
        $headers = (new HeaderCollection())
            ->withRaw('Content-Type', 'text/plain; charset=UTF-8')
            ->withRaw('Content-Disposition', 'attachment');
        $part = new Part(headers: $headers, body: 'hello');
        $driver = new PlainTextViewer(new PlainTextFormatter(
            new HordeCharsetConverter(),
            new HordeTextFilter(),
        ));
        $registry = (new DriverRegistryBuilder())
            ->setDefault($driver)
            ->build();
        $viewer = new Viewer($registry);

        self::assertFalse($viewer->canRender(new RenderRequest($part, RenderMode::Inline)));
    }
}
