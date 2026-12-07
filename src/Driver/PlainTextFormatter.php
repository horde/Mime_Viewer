<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Driver;

use Horde\Mime\Part;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\Support\CharsetConverter;
use Horde\Mime\Viewer\Support\TextFilter;
use Horde\Text\Filter\Filter\Text2html;
use Horde\Text\Flowed\TextFlowed;

final readonly class PlainTextFormatter implements PlainTextFormatting
{
    public function __construct(
        private CharsetConverter $charsetConverter,
        private TextFilter $textFilter,
    ) {}

    public function format(Part $part, RenderMode $mode): string
    {
        $charset = $part->charset() ?? 'us-ascii';
        $text = $part->bodyString();

        if ($part->contentType()->param('format') === 'flowed') {
            $flowed = new TextFlowed($text, $charset);
            $flowed->setMaxLength(0);
            $flowed->setDelSp($part->contentType()->param('delsp') === 'yes');
            $text = $flowed->toFixed();
        }

        $text = $this->charsetConverter->convert($text, $charset, 'UTF-8');
        $html = $this->textFilter->filter($text, 'Text2html', [
            'charset' => 'UTF-8',
            'parselevel' => Text2html::MICRO_LINKURL,
        ]);

        return $mode === RenderMode::Full
            ? '<html><body><tt>' . $html . '</tt></body></html>'
            : $html;
    }
}
