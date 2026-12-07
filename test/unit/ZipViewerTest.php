<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde_Compress_Zip;
use Horde_Mime_Part;
use Horde_Mime_Viewer_Zip;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(Horde_Mime_Viewer_Zip::class, '_renderInfo')]
class ZipViewerTest extends TestCase
{
    public function testRenderInfo(): void
    {
        $zip = new Horde_Compress_Zip();
        $archive = $zip->compress([
            ['data' => 'hello world', 'name' => 'greeting.txt'],
            ['data' => '<?php echo 1;', 'name' => 'script.php'],
        ]);

        $part = new Horde_Mime_Part();
        $part->setMimeId('1');
        $part->setType('application/zip');
        $part->setName('test.zip');
        $part->setContents($archive);

        $viewer = new Horde_Mime_Viewer_Zip($part, ['charset' => 'UTF-8']);
        $result = $viewer->render('info');

        $this->assertIsArray($result);
        $this->assertNotEmpty($result);

        $output = current($result);
        $this->assertArrayHasKey('data', $output);
        $this->assertArrayHasKey('type', $output);
        $this->assertStringContainsString('text/html', $output['type']);
        $this->assertStringContainsString('greeting.txt', $output['data']);
        $this->assertStringContainsString('script.php', $output['data']);
        $this->assertStringContainsString('File&nbsp;Count:&nbsp;2&nbsp;files', $output['data']);
    }
}
