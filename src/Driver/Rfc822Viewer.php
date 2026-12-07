<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Driver;

use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Viewer\DriverCapabilities;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\RenderResult;
use Horde\Mime\Viewer\RenderedPart;
use Horde\Mime\Viewer\Support\TextFilter;
use Horde\Translation\Handler;

final readonly class Rfc822Viewer implements Driver
{
    private const HEADERS = [
        'date' => 'Date',
        'from' => 'From',
        'to' => 'To',
        'cc' => 'Cc',
        'bcc' => 'Bcc',
        'reply-to' => 'Reply-To',
        'subject' => 'Subject',
    ];

    public function __construct(
        private Handler $translation,
        private TextFilter $textFilter,
    ) {}

    public function capabilities(): DriverCapabilities
    {
        return new DriverCapabilities(full: true, info: true);
    }

    public function render(RenderRequest $request): RenderResult
    {
        if ($request->mode === RenderMode::Full) {
            return RenderResult::forPart(new RenderedPart(
                $request->mimeId,
                $request->part->bodyString(),
                'text/plain; charset=' . ($request->part->charset() ?? 'us-ascii'),
            ));
        }

        [$headerText] = $this->splitHeadersAndBody($request->part->bodyString());
        $headers = HeaderCollection::parse($headerText);
        $output = [];
        foreach (self::HEADERS as $name => $label) {
            $value = $headers->get($name)?->value();
            if ($value !== null && $value !== '') {
                $output[] = '<strong>' . htmlspecialchars(
                    $this->translation->t($label),
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8',
                ) . ':</strong> ' . htmlspecialchars(
                    $value,
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8',
                );
            }
        }

        $html = empty($output)
            ? ''
            : '<div class="fixed mimeHeaders">'
                . $this->textFilter->filter(implode("<br />\n", $output), 'emails')
                . '</div>';

        return RenderResult::forPart(new RenderedPart(
            $request->mimeId,
            $html,
            'text/html; charset=UTF-8',
        ));
    }

    /** @return array{string, string} */
    private function splitHeadersAndBody(string $message): array
    {
        $separator = strpos($message, "\r\n\r\n");
        if ($separator !== false) {
            return [substr($message, 0, $separator), substr($message, $separator + 4)];
        }

        $separator = strpos($message, "\n\n");
        if ($separator !== false) {
            return [substr($message, 0, $separator), substr($message, $separator + 2)];
        }

        return [$message, ''];
    }
}
