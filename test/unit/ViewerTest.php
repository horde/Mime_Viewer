<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\DefaultViewer;
use Horde\Mime\Viewer\Exception\UnsupportedRenderModeException;
use Horde\Mime\Viewer\Registry\DriverRegistryBuilder;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\Viewer;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(Viewer::class, 'canRender')]
#[CoversMethod(Viewer::class, 'render')]
class ViewerTest extends TestCase
{
    public function testRendersPartUsingFallbackDriver(): void
    {
        $driver = new DefaultViewer();
        $registry = (new DriverRegistryBuilder())->setDefault($driver)->build();
        $viewer = new Viewer($registry);
        $request = new RenderRequest(
            new Part(body: 'fallback body'),
            RenderMode::Raw,
            '1.2',
        );

        self::assertTrue($viewer->canRender($request));
        $result = $viewer->render($request);

        self::assertSame(['1.2'], array_keys($result->parts));
        self::assertSame('fallback body', $result->parts['1.2']->data);
        self::assertSame('application/octet-stream', $result->parts['1.2']->mediaType);
    }

    public function testRejectsUnsupportedMode(): void
    {
        $driver = new DefaultViewer();
        $registry = (new DriverRegistryBuilder())->setDefault($driver)->build();
        $viewer = new Viewer($registry);
        $request = new RenderRequest(new Part(body: 'fallback body'), RenderMode::Inline);

        self::assertFalse($viewer->canRender($request));
        $this->expectException(UnsupportedRenderModeException::class);
        $viewer->render($request);
    }

    public function testFallbackDoesNotRenderUnknownHtmlAsActiveContent(): void
    {
        $headers = (new HeaderCollection())
            ->withRaw('Content-Type', 'text/html');
        $part = new Part(headers: $headers, body: '<script>unsafe()</script>');
        $registry = (new DriverRegistryBuilder())->setDefault(new DefaultViewer())->build();
        $viewer = new Viewer($registry);
        $request = new RenderRequest($part, RenderMode::Full);

        self::assertFalse($viewer->canRender($request));
        $this->expectException(UnsupportedRenderModeException::class);
        $viewer->render($request);
    }
}
