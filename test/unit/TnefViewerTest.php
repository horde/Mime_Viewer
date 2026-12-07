<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde_Mime_Part;
use Horde_Mime_Viewer_Tnef;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(Horde_Mime_Viewer_Tnef::class, '_getEmbeddedMimeParts')]
class TnefViewerTest extends TestCase
{
    public function testReturnsEmbeddedParts(): void
    {
        $tnefBinary = base64_decode(
            file_get_contents(dirname(__DIR__) . '/files/TnefAttachments.txt')
        );

        $part = new Horde_Mime_Part();
        $part->setType('application/ms-tnef');
        $part->setName('winmail.dat');
        $part->setContents($tnefBinary);

        $viewer = new Horde_Mime_Viewer_Tnef($part, []);
        $result = $viewer->getEmbeddedMimeParts();

        $this->assertInstanceOf(Horde_Mime_Part::class, $result);
        $this->assertSame('multipart/mixed', $result->getType());

        $parts = [];
        foreach ($result as $child) {
            if ($child !== $result) {
                $parts[] = $child;
            }
        }
        $this->assertGreaterThanOrEqual(2, count($parts));
        $this->assertSame('image/jpeg', $parts[1]->getType());
        $this->assertSame('hasselhoff_birthday.jpg', $parts[1]->getName());
    }
}
