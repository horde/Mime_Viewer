<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\SyntaxHighlighterViewer;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(SyntaxHighlighterViewer::class, 'render')]
class SyntaxHighlighterViewerTest extends TestCase
{
    public function testRendersEscapedSourceWithRecognizedLanguage(): void
    {
        $headers = (new HeaderCollection())->withRaw('Content-Type', 'application/x-php');
        $part = new Part(headers: $headers, body: '<?php echo "<x>";');
        $viewer = new SyntaxHighlighterViewer();

        $result = $viewer->render(new RenderRequest($part, RenderMode::Inline));

        self::assertStringContainsString('brush: php', $result->parts['1']->data);
        self::assertStringContainsString('&lt;x&gt;', $result->parts['1']->data);
        self::assertStringNotContainsString('<x>', $result->parts['1']->data);
    }

    public function testFullModeWrapsTheHighlightedFragment(): void
    {
        $part = new Part(body: 'sample');
        $viewer = new SyntaxHighlighterViewer();

        $result = $viewer->render(new RenderRequest($part, RenderMode::Full));

        self::assertStringStartsWith('<html><body><pre class="brush: plain">', $result->parts['1']->data);
        self::assertStringEndsWith('</pre></body></html>', $result->parts['1']->data);
    }
}
