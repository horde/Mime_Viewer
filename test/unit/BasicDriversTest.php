<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\BinaryViewer;
use Horde\Mime\Viewer\Driver\ImageViewer;
use Horde\Mime\Viewer\Driver\SimpleTextViewer;
use Horde\Mime\Viewer\DriverCapabilities;
use Horde\Mime\Viewer\RenderRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BinaryViewer::class)]
#[CoversClass(ImageViewer::class)]
#[CoversClass(SimpleTextViewer::class)]
class BasicDriversTest extends TestCase
{
    public function testBinaryViewerPassesThroughBodyAndType(): void
    {
        $part = new Part(body: 'binary');
        $viewer = new BinaryViewer(new DriverCapabilities(full: true));

        $result = $viewer->render(new RenderRequest($part));

        self::assertSame('binary', $result->parts['1']->data);
        self::assertSame('application/octet-stream', $result->parts['1']->mediaType);
    }

    public function testImageViewerNormalizesLegacyMediaTypes(): void
    {
        $headers = (new HeaderCollection())->withRaw('Content-Type', 'image/pjpeg');
        $part = new Part(headers: $headers, body: 'image');
        $viewer = new ImageViewer();

        $result = $viewer->render(new RenderRequest($part));

        self::assertSame('image/jpeg', $result->parts['1']->mediaType);
        self::assertTrue($result->parts['1']->compressed);
    }

    public function testSimpleTextViewerPreservesCharset(): void
    {
        $headers = (new HeaderCollection())->withRaw(
            'Content-Type',
            'text/plain; charset=ISO-8859-1',
        );
        $part = new Part(headers: $headers, body: 'plain');
        $viewer = new SimpleTextViewer();

        $result = $viewer->render(new RenderRequest($part));

        self::assertSame('text/plain; charset=ISO-8859-1', $result->parts['1']->mediaType);
        self::assertSame('plain', $result->parts['1']->data);
    }
}
