<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Compress\CompressFactory;
use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\TnefViewer;
use Horde\Mime\Viewer\Registry\DriverRegistryBuilder;
use Horde\Mime\Viewer\Registry\MimeTypePattern;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\Viewer;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(TnefViewer::class, 'embeddedParts')]
class TnefSourceViewerTest extends TestCase
{
    public function testExtractsTypedAttachmentParts(): void
    {
        $encoded = file_get_contents(dirname(__DIR__) . '/files/TnefAttachments.txt');
        self::assertNotFalse($encoded);
        $data = base64_decode($encoded, true);
        self::assertNotFalse($data);

        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'application/ms-tnef'),
            body: $data,
        );
        $driver = new TnefViewer((new CompressFactory())->create('tnef'));
        $viewer = new Viewer((new DriverRegistryBuilder())
            ->setDefault($driver)
            ->register(new MimeTypePattern('application/ms-tnef'), $driver)
            ->build());

        $embedded = $viewer->embeddedParts(new RenderRequest($part));

        self::assertNotNull($embedded);
        self::assertSame('multipart/mixed', $embedded->fullType());
        self::assertGreaterThanOrEqual(2, $embedded->childCount());
        self::assertSame('image/jpeg', $embedded->child(1)?->fullType());
        self::assertSame('hasselhoff_birthday.jpg', $embedded->child(1)?->filename());
    }
}
