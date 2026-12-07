<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Mime\Viewer\Support\HordeHttpUriFactory;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(HordeHttpUriFactory::class, 'create')]
class UriFactoryTest extends TestCase
{
    public function testCreatesNormalizedPsr7Uri(): void
    {
        $uri = (new HordeHttpUriFactory())->create('HTTPS://Example.COM/path');

        self::assertSame('https', $uri->getScheme());
        self::assertSame('example.com', $uri->getHost());
        self::assertSame('/path', $uri->getPath());
    }
}
