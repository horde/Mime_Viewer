<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde_Compress_Rar;
use Horde_Mime_Part;
use Horde_Mime_Viewer_Rar;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(Horde_Mime_Viewer_Rar::class, '_renderInfo')]
class RarViewerTest extends TestCase
{
    public function testRenderInfo(): void
    {
        $mockRar = $this->createMock(Horde_Compress_Rar::class);
        $mockRar->expects($this->once())
            ->method('decompress')
            ->with('dummy rar content')
            ->willReturn([
                [
                    'name' => 'document.pdf',
                    'size' => 12345,
                    'csize' => 10000,
                    'date' => 1609459200,
                    'method' => 'Store',
                    'attr' => '....A',
                ],
            ]);

        $part = new Horde_Mime_Part();
        $part->setMimeId('1');
        $part->setType('application/x-rar-compressed');
        $part->setName('archive.rar');
        $part->setContents('dummy rar content');

        $viewer = new Horde_Mime_Viewer_Rar($part, [
            'charset' => 'UTF-8',
            'rar' => $mockRar,
        ]);
        $result = $viewer->render('info');

        $this->assertIsArray($result);
        $this->assertNotEmpty($result);

        $output = current($result);
        $this->assertArrayHasKey('data', $output);
        $this->assertStringContainsString('document.pdf', $output['data']);
        $this->assertStringContainsString('File&nbsp;Count:&nbsp;1&nbsp;file', $output['data']);
    }
}
