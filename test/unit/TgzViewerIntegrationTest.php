<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Compress\Driver\Gzip;
use Horde\Compress\Driver\Tar;
use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\ArchiveInfoFormatter;
use Horde\Mime\Viewer\Driver\TgzViewer;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Translation\NullHandler;
use Horde_Compress_Tar;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(TgzViewer::class, 'render')]
class TgzViewerIntegrationTest extends TestCase
{
    public function testRendersGzippedTarArchiveListing(): void
    {
        $tar = (new Horde_Compress_Tar())->compress([
            ['data' => 'tar content one', 'name' => 'file1.txt'],
            ['data' => 'tar content two', 'name' => 'file2.txt'],
        ]);
        $archive = gzencode($tar);
        self::assertNotFalse($archive);

        $part = new Part(
            headers: (new HeaderCollection())
                ->withRaw('Content-Type', 'application/gzip')
                ->withRaw('Content-Disposition', 'attachment; filename="test.tgz"'),
            body: $archive,
        );

        $rendered = (new TgzViewer(
            new Gzip(),
            new Tar(),
            new ArchiveInfoFormatter(new NullHandler()),
        ))
            ->render(new RenderRequest($part, RenderMode::Info))
            ->parts['1'];

        self::assertStringContainsString('file1.txt', $rendered->data);
        self::assertStringContainsString('file2.txt', $rendered->data);
        self::assertStringContainsString('File Count: 2 files', $rendered->data);
        self::assertTrue($rendered->compressed);
    }
}
