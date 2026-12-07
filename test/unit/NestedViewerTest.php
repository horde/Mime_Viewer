<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\BinaryViewer;
use Horde\Mime\Viewer\Driver\ReportViewer;
use Horde\Mime\Viewer\Driver\SecurityViewer;
use Horde\Mime\Viewer\Registry\DriverRegistryBuilder;
use Horde\Mime\Viewer\Registry\MimeTypePattern;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\Viewer;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(ReportViewer::class, 'render')]
#[CoversMethod(SecurityViewer::class, 'render')]
class NestedViewerTest extends TestCase
{
    public function testReportViewerDelegatesByReportType(): void
    {
        $part = new Part(
            headers: (new HeaderCollection())->withRaw(
                'Content-Type',
                'multipart/report; report-type=delivery-status',
            ),
            body: 'report body',
        );
        $viewer = new Viewer((new DriverRegistryBuilder())
            ->setDefault(new BinaryViewer())
            ->register(new MimeTypePattern('multipart/report'), new ReportViewer())
            ->register(new MimeTypePattern('message/delivery-status'), new BinaryViewer())
            ->build());

        $result = $viewer->render(new RenderRequest($part));

        self::assertSame('report body', $result->parts['1']->data);
    }

    public function testSecurityViewerDelegatesUsingProtocolParameter(): void
    {
        $part = new Part(
            headers: (new HeaderCollection())->withRaw(
                'Content-Type',
                'multipart/signed; protocol="application/pgp-signature"',
            ),
            body: 'signed content',
        );
        $viewer = new Viewer((new DriverRegistryBuilder())
            ->setDefault(new BinaryViewer())
            ->register(new MimeTypePattern('multipart/signed'), new SecurityViewer())
            ->register(new MimeTypePattern('application/pgp-signature'), new BinaryViewer())
            ->build());

        $result = $viewer->render(new RenderRequest($part));

        self::assertSame('signed content', $result->parts['1']->data);
    }
}
