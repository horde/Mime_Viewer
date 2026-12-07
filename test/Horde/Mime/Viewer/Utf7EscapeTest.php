<?php

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * @category   Horde
 * @copyright  2026 Horde LLC
 * @license    http://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package    Mime
 * @subpackage UnitTests
 */

namespace Horde\Mime\Viewer\Test;

use Horde\Test\TestCase;
use Horde_Mime_Part;
use Horde_Mime_Viewer_Enriched;
use Horde_Mime_Viewer_Richtext;

/**
 * Charsets such as UTF-7 must not turn into markup after escaping.
 *
 * @coversNothing
 */
class Utf7EscapeTest extends TestCase
{
    // "<img src=x onerror=alert(1)>" in UTF-7
    private const PAYLOAD = 'x +ADw-img src+AD0-x onerror+AD0-alert(1)+AD4-';

    private function render(string $class, string $type): string
    {
        $part = new Horde_Mime_Part();
        $part->setType($type);
        $part->setCharset('utf-7');
        $part->setContents(self::PAYLOAD);
        $viewer = new $class($part);
        $out = current($viewer->render('inline'));
        return $out['data'];
    }

    public function testEnrichedUtf7IsEscaped(): void
    {
        $html = $this->render(Horde_Mime_Viewer_Enriched::class, 'text/enriched');
        $this->assertStringNotContainsString('<img', $html);
    }

    public function testRichtextUtf7IsEscaped(): void
    {
        $html = $this->render(Horde_Mime_Viewer_Richtext::class, 'text/richtext');
        $this->assertStringNotContainsString('<img', $html);
    }
}
