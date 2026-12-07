<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\SmilViewer;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\Support\HordeHttpUriFactory;
use Horde\Mime\Viewer\Support\HtmlSanitizer;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(SmilViewer::class, 'render')]
class SmilViewerTest extends TestCase
{
    public function testRendersSafeTextAndRelativeImages(): void
    {
        $sanitizer = $this->createMock(HtmlSanitizer::class);
        $sanitizer->expects(self::once())
            ->method('sanitize')
            ->with(self::stringContains('<img src="diagram.png">'), 'UTF-8', true)
            ->willReturnArgument(0);
        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'application/smil+xml'),
            body: '<smil><body><text> Presentation </text><img src="diagram.png"/>'
                . '<img src="https://tracker.example/pixel.png"/>'
                . '<img src="../private.png"/></body></smil>',
        );

        $result = (new SmilViewer($sanitizer, new HordeHttpUriFactory()))
            ->render(new RenderRequest($part, RenderMode::Full));

        self::assertStringContainsString('Presentation', $result->parts['1']->data);
        self::assertStringContainsString('<img src="diagram.png">', $result->parts['1']->data);
        self::assertStringNotContainsString('tracker.example', $result->parts['1']->data);
        self::assertStringNotContainsString('private.png', $result->parts['1']->data);
    }
}
