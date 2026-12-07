<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde_Compress_Tar;
use Horde_Mime_Part;
use Horde_Mime_Viewer_Tgz;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(Horde_Mime_Viewer_Tgz::class, '_renderInfo')]
class TgzViewerTest extends TestCase
{
    public function testRenderInfo(): void
    {
        $tar = new Horde_Compress_Tar();
        $archive = $tar->compress([
            ['data' => 'tar content one', 'name' => 'file1.txt'],
            ['data' => 'tar content two', 'name' => 'file2.txt'],
        ]);

        $part = new Horde_Mime_Part();
        $part->setMimeId('1');
        $part->setType('application/x-tar');
        $part->setName('test.tar');
        $part->setContents($archive);

        $viewer = new Horde_Mime_Viewer_Tgz($part, ['charset' => 'UTF-8']);
        $result = $viewer->render('info');

        $this->assertIsArray($result);
        $this->assertNotEmpty($result);

        $output = current($result);
        $this->assertArrayHasKey('data', $output);
        $this->assertStringContainsString('text/html', $output['type']);
        $this->assertStringContainsString('file1.txt', $output['data']);
        $this->assertStringContainsString('file2.txt', $output['data']);
        $this->assertStringContainsString('File&nbsp;Count:&nbsp;2&nbsp;files', $output['data']);
    }
}
