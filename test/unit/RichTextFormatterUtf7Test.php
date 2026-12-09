<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\MarkupViewer;
use Horde\Mime\Viewer\Driver\RichTextFormatter;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\Support\HordeCharsetConverter;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(RichTextFormatter::class, 'format')]
class RichTextFormatterUtf7Test extends TestCase
{
    public function testUtf7IsEscaped(): void
    {
        $viewer = new MarkupViewer(new RichTextFormatter(new HordeCharsetConverter()));
        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'text/richtext; charset=utf-7'),
            body: 'x +ADw-img src+AD0-x onerror+AD0-alert(1)+AD4-',
        );

        $out = $viewer->render(new RenderRequest($part, RenderMode::Inline))->parts['1']->data;

        self::assertStringNotContainsString('<img', $out);
    }
}
