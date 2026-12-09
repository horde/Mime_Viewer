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
use Horde\Mime\Viewer\Support\HordeHtmlSanitizer;
use Horde\Mime\Viewer\Support\HordeTextFilter;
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
            ->willReturn('<p>Converted</p><script>alert(1)</script><a href="javascript:alert(2)">x</a>');
        $part = new Part(
            headers: (new HeaderCollection())
                ->withRaw('Content-Type', 'application/msword'),
            body: $document,
        );

        $rendered = (new DocumentConverterViewer(
            $converter,
            DocumentFormat::MsWord,
            new HordeHtmlSanitizer(new HordeTextFilter()),
        ))
            ->render(new RenderRequest($part))
            ->parts['1'];

        self::assertStringContainsString('Converted', $rendered->data);
        self::assertStringNotContainsString('<script', $rendered->data);
        self::assertStringNotContainsString('javascript:', $rendered->data);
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
        (new DocumentConverterViewer(
            $converter,
            DocumentFormat::MsWord,
            new HordeHtmlSanitizer(new HordeTextFilter()),
        ))
            ->render(new RenderRequest($part, RenderMode::Inline));
    }
}
