<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\DocumentConverter;
use Horde\Mime\Viewer\Driver\DocumentConverterViewer;
use Horde\Mime\Viewer\Driver\DocumentFormat;
use Horde\Mime\Viewer\Exception\UnsupportedRenderModeException;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(DocumentConverterViewer::class, 'render')]
class DocumentConverterViewerTest extends TestCase
{
    public function testPassesDocumentToTypedConverter(): void
    {
        $document = "\x00legacy document";
        $converter = $this->createMock(DocumentConverter::class);
        $converter->expects(self::once())
            ->method('toHtml')
            ->with($document, DocumentFormat::MsWord)
            ->willReturn('<p>Converted</p>');
        $part = new Part(
            headers: (new HeaderCollection())
                ->withRaw('Content-Type', 'application/msword'),
            body: $document,
        );

        $rendered = (new DocumentConverterViewer($converter, DocumentFormat::MsWord))
            ->render(new RenderRequest($part))
            ->parts['1'];

        self::assertSame('<p>Converted</p>', $rendered->data);
        self::assertSame('text/html; charset=UTF-8', $rendered->mediaType);
    }

    public function testRejectsUnsupportedModesWithoutInvokingConverter(): void
    {
        $converter = $this->createMock(DocumentConverter::class);
        $converter->expects(self::never())->method('toHtml');
        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'application/msword'),
            body: 'document',
        );

        $this->expectException(UnsupportedRenderModeException::class);
        (new DocumentConverterViewer($converter, DocumentFormat::MsWord))
            ->render(new RenderRequest($part, RenderMode::Inline));
    }
}
