<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Compress\Driver\Zip;
use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\ArchiveInfoFormatter;
use Horde\Mime\Viewer\Driver\ZipViewer;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Translation\NullHandler;
use Horde_Compress_Zip;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(ZipViewer::class, 'render')]
class ZipViewerIntegrationTest extends TestCase
{
    public function testRendersRealZipArchiveListing(): void
    {
        $archive = (new Horde_Compress_Zip())->compress([
            ['data' => 'hello world', 'name' => 'greeting.txt'],
            ['data' => '<?php echo 1;', 'name' => 'script.php'],
        ]);
        $part = new Part(
            headers: (new HeaderCollection())
                ->withRaw('Content-Type', 'application/zip')
                ->withRaw('Content-Disposition', 'attachment; filename="test.zip"'),
            body: $archive,
        );

        $rendered = (new ZipViewer(new Zip(), new ArchiveInfoFormatter(new NullHandler())))
            ->render(new RenderRequest($part, RenderMode::Info))
            ->parts['1'];

        self::assertStringContainsString('greeting.txt', $rendered->data);
        self::assertStringContainsString('script.php', $rendered->data);
        self::assertStringContainsString('File Count: 2 files', $rendered->data);
        self::assertTrue($rendered->compressed);
    }
}
