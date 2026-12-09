<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\EnrichedTextFormatter;
use Horde\Mime\Viewer\Driver\MarkupViewer;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\Support\HordeCharsetConverter;
use Horde\Mime\Viewer\Support\HordeTextFilter;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(EnrichedTextFormatter::class, 'format')]
class EnrichedTextFormatterUtf7Test extends TestCase
{
    public function testUtf7IsEscaped(): void
    {
        $viewer = new MarkupViewer(new EnrichedTextFormatter(
            new HordeCharsetConverter(),
            new HordeTextFilter(),
        ));
        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'text/enriched; charset=utf-7'),
            body: 'x +ADw-img src+AD0-x onerror+AD0-alert(1)+AD4-',
        );

        $out = $viewer->render(new RenderRequest($part, RenderMode::Inline))->parts['1']->data;

        self::assertStringNotContainsString('<img', $out);
    }
}
