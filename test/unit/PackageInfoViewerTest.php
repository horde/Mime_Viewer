<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\PackageFormat;
use Horde\Mime\Viewer\Driver\PackageInfoViewer;
use Horde\Mime\Viewer\Driver\PackageInformationProvider;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(PackageInfoViewer::class, 'render')]
class PackageInfoViewerTest extends TestCase
{
    public function testRendersEscapedPackageMetadata(): void
    {
        $package = "\x00debian-package";
        $provider = $this->createMock(PackageInformationProvider::class);
        $provider->expects(self::once())
            ->method('describe')
            ->with($package, PackageFormat::Debian)
            ->willReturn("Package: <script>alert(1)</script>\n");
        $part = new Part(
            headers: (new HeaderCollection())->withRaw('Content-Type', 'application/vnd.debian.binary-package'),
            body: $package,
        );

        $rendered = (new PackageInfoViewer($provider, PackageFormat::Debian))
            ->render(new RenderRequest($part, RenderMode::Info))
            ->parts['1'];

        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $rendered->data);
        self::assertStringNotContainsString('<script>alert(1)</script>', $rendered->data);
        self::assertTrue($rendered->compressed);
    }
}
