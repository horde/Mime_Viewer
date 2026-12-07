<?php

declare(strict_types=1);

/**
 * Copyright 2022-2026 Horde LLC (http://www.horde.org/)
 *
 * @category   Horde
 * @copyright  2022 Horde LLC
 * @license    http://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package    Mime
 * @subpackage UnitTests
 */

namespace Horde\Mime\Viewer\Test;

use Horde_Compress_Zip;
use Horde_Mime_Part;
use Horde_Mime_Viewer_Ooo;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

#[CoversMethod(Horde_Mime_Viewer_Ooo::class, '_render')]
class OooTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testXssVulnerability(): void
    {
        $mimePart = new Horde_Mime_Part();
        $mimePart->setContents(file_get_contents(dirname(__DIR__) . '/files/xss.odt'));
        $viewer = new Horde_Mime_Viewer_Ooo(
            $mimePart,
            ['zip' => new Horde_Compress_Zip()]
        );
        $html = current($this->renderWithExpectedWarnings($viewer));

        $this->assertIsArray($html);
        $this->assertArrayHasKey('data', $html);
        $this->assertStringNotContainsString(
            "<script>alert('xss demonstration');</script>",
            $html['data']
        );
        $this->assertStringNotContainsString("javascript:alert('xss')", $html['data']);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testOooViewerRenderFull(): void
    {
        $part = new Horde_Mime_Part();
        $part->setType('application/vnd.oasis.opendocument.text');
        $part->setContents(file_get_contents(dirname(__DIR__) . '/files/xss.odt'));

        $viewer = new Horde_Mime_Viewer_Ooo($part, []);
        $result = $this->renderWithExpectedWarnings($viewer);

        $this->assertNotEmpty($result);

        $output = current($result);
        $this->assertArrayHasKey('data', $output);
        $this->assertStringContainsString('text/html', $output['type']);
    }

    private function renderWithExpectedWarnings(Horde_Mime_Viewer_Ooo $viewer): array
    {
        $warnings = [];
        set_error_handler(
            static function (int $severity, string $message) use (&$warnings): bool {
                if ($severity !== E_WARNING) {
                    return false;
                }

                $warnings[] = $message;
                return true;
            }
        );
        try {
            $result = $viewer->render('full');
        } finally {
            restore_error_handler();
        }

        $this->assertCount(2, $warnings);
        $this->assertStringContainsString(
            "Using default element rule for ODF element 'draw:object'",
            $warnings[0]
        );
        $this->assertStringContainsString(
            "No alternate text ('svg:title' element) set for",
            $warnings[1]
        );
        $this->assertIsArray($result);

        return $result;
    }
}
