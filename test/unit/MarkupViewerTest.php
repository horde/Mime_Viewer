<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\EnrichedTextFormatter;
use Horde\Mime\Viewer\Driver\MarkupViewer;
use Horde\Mime\Viewer\Driver\RichTextFormatter;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\Support\HordeCharsetConverter;
use Horde\Mime\Viewer\Support\HordeTextFilter;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(EnrichedTextFormatter::class, 'format')]
#[CoversMethod(RichTextFormatter::class, 'format')]
#[CoversMethod(MarkupViewer::class, 'render')]
class MarkupViewerTest extends TestCase
{
    public function testEnrichedTextConvertsFormattingAndEscapesHtml(): void
    {
        $viewer = new MarkupViewer(new EnrichedTextFormatter(
            new HordeCharsetConverter(),
            new HordeTextFilter(),
        ));
        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'text/enriched; charset=UTF-8'),
            body: '<bold>hello</bold><script>alert(1)</script>',
        );

        $result = $viewer->render(new RenderRequest($part, RenderMode::Inline));

        self::assertStringContainsString('font-weight: bold', $result->parts['1']->data);
        self::assertStringNotContainsString('<script>', $result->parts['1']->data);
    }

    public function testRichTextConvertsFormattingAndEscapesHtml(): void
    {
        $viewer = new MarkupViewer(new RichTextFormatter(new HordeCharsetConverter()));
        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'text/richtext; charset=UTF-8'),
            body: '<italic>hello</italic><script>alert(1)</script>',
        );

        $result = $viewer->render(new RenderRequest($part, RenderMode::Full));

        self::assertStringContainsString('<html><body>', $result->parts['1']->data);
        self::assertStringContainsString('font-style: italic', $result->parts['1']->data);
        self::assertStringNotContainsString('<script>', $result->parts['1']->data);
    }
}
