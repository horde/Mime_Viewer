<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde_Mime_Part;
use Horde_Mime_Viewer_Richtext;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(Horde_Mime_Viewer_Richtext::class, '_renderInline')]
class RichtextUtf7EscapeTest extends TestCase
{
    // "<img src=x onerror=alert(1)>" in UTF-7
    private const PAYLOAD = 'x +ADw-img src+AD0-x onerror+AD0-alert(1)+AD4-';

    public function testUtf7IsEscaped(): void
    {
        $part = new Horde_Mime_Part();
        $part->setMimeId('1');
        $part->setType('text/richtext');
        $part->setCharset('utf-7');
        $part->setContents(self::PAYLOAD);
        $viewer = new Horde_Mime_Viewer_Richtext($part);
        $output = current($viewer->render('inline'));

        $this->assertStringNotContainsString('<img', $output['data']);
    }
}
