<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Compress\CompressorInterface;
use Horde\Compress\Exception as CompressException;
use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\ArchiveInfoFormatter;
use Horde\Mime\Viewer\Driver\TgzViewer;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Translation\NullHandler;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(TgzViewer::class, 'render')]
class TgzSourceViewerTest extends TestCase
{
    public function testRendersCompressedTarListing(): void
    {
        $gzip = $this->createMock(CompressorInterface::class);
        $gzip->expects(self::once())
            ->method('decompress')
            ->with('gzip-data')
            ->willReturn([['data' => 'tar-data']]);
        $tar = $this->createMock(CompressorInterface::class);
        $tar->expects(self::once())
            ->method('decompress')
            ->with('tar-data')
            ->willReturn([[
                'name' => 'file.txt',
                'size' => 42,
                'date' => 1_700_000_000,
                'attr' => '-rw-r--r--',
            ]]);
        $part = new Part(
            headers: (new HeaderCollection())
                ->withRaw('Content-Type', 'application/gzip')
                ->withRaw('Content-Disposition', 'attachment; filename="bundle.tgz"'),
            body: 'gzip-data',
        );

        $result = (new TgzViewer($gzip, $tar, new ArchiveInfoFormatter(new NullHandler())))
            ->render(new RenderRequest($part, RenderMode::Info));

        self::assertStringContainsString('Archive Name: bundle.tgz', $result->parts['1']->data);
        self::assertStringContainsString('file.txt', $result->parts['1']->data);
        self::assertTrue($result->parts['1']->compressed);
    }

    public function testRendersPlainTarWhenGzipDecodingFails(): void
    {
        $gzip = $this->createMock(CompressorInterface::class);
        $gzip->expects(self::once())
            ->method('decompress')
            ->with('tar-data')
            ->willThrowException(new CompressException('Not gzip.'));
        $tar = $this->createMock(CompressorInterface::class);
        $tar->expects(self::once())
            ->method('decompress')
            ->with('tar-data')
            ->willReturn([]);
        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'application/x-tar'),
            body: 'tar-data',
        );

        $result = (new TgzViewer($gzip, $tar, new ArchiveInfoFormatter(new NullHandler())))
            ->render(new RenderRequest($part, RenderMode::Info));

        self::assertFalse($result->parts['1']->compressed);
        self::assertStringContainsString('File Count: 0', $result->parts['1']->data);
    }
}
