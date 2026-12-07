<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Compress\CompressorInterface;
use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\ArchiveInfoFormatter;
use Horde\Mime\Viewer\Driver\RarViewer;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Translation\NullHandler;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(RarViewer::class, 'render')]
class RarSourceViewerTest extends TestCase
{
    public function testRendersArchiveListing(): void
    {
        $decoder = $this->createMock(CompressorInterface::class);
        $decoder->expects(self::once())
            ->method('decompress')
            ->with('archive-data')
            ->willReturn([[
                'name' => 'document.txt',
                'size' => 80,
                'csize' => 40,
                'date' => 1_700_000_000,
                'method' => 'Normal',
                'attr' => '-----',
            ]]);
        $part = new Part(
            headers: (new HeaderCollection())
                ->withRaw('Content-Type', 'application/vnd.rar')
                ->withRaw('Content-Disposition', 'attachment; filename="bundle.rar"'),
            body: 'archive-data',
        );

        $result = (new RarViewer($decoder, new ArchiveInfoFormatter(new NullHandler())))
            ->render(new RenderRequest($part, RenderMode::Info));

        self::assertStringContainsString('Archive Name: bundle.rar', $result->parts['1']->data);
        self::assertStringContainsString('document.txt', $result->parts['1']->data);
        self::assertStringContainsString('50.0%', $result->parts['1']->data);
        self::assertTrue($result->parts['1']->compressed);
    }
}
