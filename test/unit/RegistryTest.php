<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Mime\Viewer\Driver\DefaultViewer;
use Horde\Mime\Viewer\Exception\ViewerException;
use Horde\Mime\Viewer\Registry\DriverRegistry;
use Horde\Mime\Viewer\Registry\DriverRegistryBuilder;
use Horde\Mime\Viewer\Registry\MimeTypePattern;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(MimeTypePattern::class)]
#[CoversClass(DriverRegistryBuilder::class)]
#[CoversClass(DriverRegistry::class)]
class RegistryTest extends TestCase
{
    public function testExactPatternTakesPrecedenceOverWildcard(): void
    {
        $default = new DefaultViewer();
        $wildcard = new DefaultViewer();
        $exact = new DefaultViewer();
        $builder = (new DriverRegistryBuilder())
            ->setDefault($default)
            ->register(new MimeTypePattern('text/*'), $wildcard)
            ->register(new MimeTypePattern('text/plain'), $exact, -20);

        self::assertSame($exact, $builder->build()->resolve('TEXT/PLAIN'));
        self::assertSame($wildcard, $builder->build()->resolve('text/html'));
        self::assertSame($default, $builder->build()->resolve('application/octet-stream'));
    }

    public function testPriorityResolvesWildcardRegistrations(): void
    {
        $lowPriority = new DefaultViewer();
        $highPriority = new DefaultViewer();
        $registry = (new DriverRegistryBuilder())
            ->setDefault(new DefaultViewer())
            ->register(new MimeTypePattern('text/*'), $lowPriority, 1)
            ->register(new MimeTypePattern('text/*'), $highPriority, 2)
            ->build();

        self::assertSame($highPriority, $registry->resolve('text/html'));
    }

    public function testAppBuilderCreatesAnIsolatedRegistryFromCoreDefaults(): void
    {
        $coreDefault = new DefaultViewer();
        $coreWildcard = new DefaultViewer();
        $coreRegistry = (new DriverRegistryBuilder())
            ->setDefault($coreDefault)
            ->register(new MimeTypePattern('text/*'), $coreWildcard)
            ->build();
        $appDriver = new DefaultViewer();
        $appRegistry = (new DriverRegistryBuilder($coreRegistry))
            ->register(new MimeTypePattern('text/html'), $appDriver)
            ->build();

        self::assertSame($coreWildcard, $coreRegistry->resolve('text/html'));
        self::assertSame($appDriver, $appRegistry->resolve('text/html'));
        self::assertSame($coreDefault, $appRegistry->resolve('application/octet-stream'));
    }

    public function testDuplicateRegistrationAtSamePriorityIsRejected(): void
    {
        $builder = (new DriverRegistryBuilder())
            ->setDefault(new DefaultViewer())
            ->register(new MimeTypePattern('text/plain'), new DefaultViewer())
            ->register(new MimeTypePattern('text/plain'), new DefaultViewer());

        $this->expectException(ViewerException::class);
        $builder->build();
    }

    public function testMissingDefaultDriverIsRejected(): void
    {
        $this->expectException(ViewerException::class);
        (new DriverRegistryBuilder())->build();
    }
}
