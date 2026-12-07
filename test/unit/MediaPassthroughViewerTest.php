<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\MediaPassthroughViewer;
use Horde\Mime\Viewer\RenderRequest;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(MediaPassthroughViewer::class, 'render')]
class MediaPassthroughViewerTest extends TestCase
{
    public function testPreservesBinaryContentAndOriginalMediaType(): void
    {
        $body = "\x00\x01\xFF";
        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'application/pdf'),
            body: $body,
        );

        $rendered = (new MediaPassthroughViewer())->render(new RenderRequest($part))->parts['1'];

        self::assertSame($body, $rendered->data);
        self::assertSame('application/pdf', $rendered->mediaType);
    }
}
