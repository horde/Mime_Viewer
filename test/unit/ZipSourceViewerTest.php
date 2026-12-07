<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Compress\CompressorInterface;
use Horde\Compress\Driver\Zip;
use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\ArchiveInfoFormatter;
use Horde\Mime\Viewer\Driver\ZipViewer;
use Horde\Mime\Viewer\Exception\UnsupportedRenderModeException;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Translation\NullHandler;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(ZipViewer::class, 'render')]
class ZipSourceViewerTest extends TestCase
{
    public function testRendersEscapedArchiveMetadata(): void
    {
        $decoder = $this->createMock(CompressorInterface::class);
        $decoder->expects(self::once())
            ->method('decompress')
            ->with('archive-data', ['action' => Zip::ZIP_LIST])
            ->willReturn([[
                'name' => '<script>alert(1)</script>.txt',
                'size' => 100,
                'csize' => 50,
                'date' => 1_700_000_000,
                'method' => 'Deflate',
                'attr' => '-----',
            ]]);
        $part = new Part(
            headers: (new HeaderCollection())
                ->withRaw('Content-Type', 'application/zip')
                ->withRaw('Content-Disposition', 'attachment; filename="bundle.zip"'),
            body: 'archive-data',
        );

        $result = (new ZipViewer($decoder, new ArchiveInfoFormatter(new NullHandler())))
            ->render(new RenderRequest($part, RenderMode::Info));
        $rendered = $result->parts['1'];

        self::assertStringContainsString('Archive Name: bundle.zip', $rendered->data);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;.txt', $rendered->data);
        self::assertStringNotContainsString('<script>alert(1)</script>', $rendered->data);
        self::assertStringContainsString('50.0%', $rendered->data);
        self::assertTrue($rendered->compressed);
    }

    public function testRejectsUnsupportedRenderModes(): void
    {
        $decoder = $this->createMock(CompressorInterface::class);
        $decoder->expects(self::never())->method('decompress');
        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'application/zip'),
            body: 'archive-data',
        );

        $this->expectException(UnsupportedRenderModeException::class);
        (new ZipViewer($decoder, new ArchiveInfoFormatter(new NullHandler())))
            ->render(new RenderRequest($part));
    }
}
