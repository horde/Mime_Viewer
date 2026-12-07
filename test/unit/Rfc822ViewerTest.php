<?php

declare(strict_types=1);

namespace Horde\Mime\Viewer\Test;

use Horde\Mime\Part;
use Horde\Mime\Viewer\Driver\Rfc822Viewer;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\Support\HordeTextFilter;
use Horde\Translation\Handler;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(Rfc822Viewer::class, 'render')]
class Rfc822ViewerTest extends TestCase
{
    public function testFullModeReturnsTheEncapsulatedMessage(): void
    {
        $viewer = new Rfc822Viewer($this->translation(), new HordeTextFilter());
        $part = new Part(body: "Subject: Test\r\n\r\nMessage body");

        $result = $viewer->render(new RenderRequest($part, RenderMode::Full));

        self::assertSame("Subject: Test\r\n\r\nMessage body", $result->parts['1']->data);
        self::assertStringStartsWith('text/plain;', $result->parts['1']->mediaType);
    }

    public function testInfoModeShowsEscapedSelectedHeaders(): void
    {
        $viewer = new Rfc822Viewer($this->translation(), new HordeTextFilter());
        $part = new Part(
            body: "From: sender@example.test\r\nSubject: <script>bad</script>\r\n\r\nBody",
        );

        $result = $viewer->render(new RenderRequest($part, RenderMode::Info));

        self::assertStringContainsString('sender@example.test', $result->parts['1']->data);
        self::assertStringContainsString('&lt;script&gt;', $result->parts['1']->data);
        self::assertStringNotContainsString('<script>', $result->parts['1']->data);
    }

    private function translation(): Handler
    {
        return new IdentityTranslationHandler();
    }
}

final class IdentityTranslationHandler implements Handler
{
    public function t(string $message): string
    {
        return $message;
    }

    public function ngettext(string $singular, string $plural, int $number): string
    {
        return $number === 1 ? $singular : $plural;
    }

    public function format(string $message, array $params = [], ?string $locale = null): string
    {
        return $message;
    }
}
