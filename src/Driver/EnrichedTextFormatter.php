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
use Horde\Mime\Viewer\Exception\ViewerException;
use Horde\Mime\Viewer\Support\CharsetConverter;
use Horde\Mime\Viewer\Support\TextFilter;

final readonly class EnrichedTextFormatter implements MarkupTextFormatter
{
    public function __construct(
        private CharsetConverter $charsetConverter,
        private TextFilter $textFilter,
    ) {}

    public function format(Part $part): string
    {
        $text = trim($this->charsetConverter->convert(
            $part->bodyString(),
            $part->charset() ?? 'us-ascii',
            'UTF-8',
        ));
        if ($text === '') {
            return '';
        }

        $text = ' ' . str_replace('<<', chr(1), $text) . ' ';
        $text = strip_tags(
            $text,
            '<param><bold><italic><underline><fixed><excerpt><smaller><bigger>'
                . '<center><color><fontfamily><flushleft><flushright><flushboth><paraindent>',
        );
        $text = str_replace(chr(1), '<<', $text);

        $text = $this->replace([
            '/<color><param>([\da-fA-F]+),([\da-fA-F]+),([\da-fA-F]+)<\/param>/Uis' => '<color r=\1 g=\2 b=\3>',
            '/<color><param>(red|blue|green|yellow|cyan|magenta|black|white)<\/param>/Uis' => '<color n=\1>',
            '/<fontfamily><param>(\w+)<\/param>/Uis' => '<fontfamily f=\1>',
            '/<param>.*<\/param>/Uis' => '',
            '/([^\n])\r\n([^\r])/' => '\1 \2',
            '/(\r\n)\r\n/' => '\1',
        ], $text);

        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $text = $this->replace([
            '/(?<!&lt;)&lt;bold.*&gt;(.*)&lt;\/bold&gt;/Uis' => '<span style="font-weight: bold">\1</span>',
            '/(?<!&lt;)&lt;italic.*&gt;(.*)&lt;\/italic&gt;/Uis' => '<span style="font-style: italic">\1</span>',
            '/(?<!&lt;)&lt;underline.*&gt;(.*)&lt;\/underline&gt;/Uis' => '<span style="text-decoration: underline">\1</span>',
        ], $text);

        $text = preg_replace_callback(
            '/(?<!&lt;)&lt;color r=([\da-fA-F]+) g=([\da-fA-F]+) b=([\da-fA-F]+)&gt;(.*)&lt;\/color&gt;/Uis',
            $this->colorize(...),
            $text,
        );
        if ($text === null) {
            throw new ViewerException('Unable to render enriched text color markup.');
        }

        $text = $this->replace([
            '/(?<!&lt;)&lt;color n=(red|blue|green|yellow|cyan|magenta|black|white)&gt;(.*)&lt;\/color&gt;/Uis' => '<span style="color: \1">\2</span>',
            '/(?<!&lt;)&lt;fontfamily&gt;(.*)&lt;\/fontfamily&gt;/Uis' => '\1',
            '/(?<!&lt;)&lt;fontfamily f=(\w+)&gt;(.*)&lt;\/fontfamily&gt;/Uis' => '<span style="font-family: \1">\2</span>',
            '/(?<!&lt;)&lt;smaller.*&gt;/Uis' => '<span style="font-size: smaller">',
            '/(?<!&lt;)&lt;\/smaller&gt;/Uis' => '</span>',
            '/(?<!&lt;)&lt;bigger.*&gt;/Uis' => '<span style="font-size: larger">',
            '/(?<!&lt;)&lt;\/bigger&gt;/Uis' => '</span>',
            '/(?<!&lt;)&lt;fixed.*&gt;(.*)&lt;\/fixed&gt;/Uis' => '<font face="fixed">\1</font>',
            '/(?<!&lt;)&lt;center.*&gt;(.*)&lt;\/center&gt;/Uis' => '<div align="center">\1</div>',
            '/(?<!&lt;)&lt;flushleft.*&gt;(.*)&lt;\/flushleft&gt;/Uis' => '<div align="left">\1</div>',
            '/(?<!&lt;)&lt;flushright.*&gt;(.*)&lt;\/flushright&gt;/Uis' => '<div align="right">\1</div>',
            '/(?<!&lt;)&lt;flushboth.*&gt;(.*)&lt;\/flushboth&gt;/Uis' => '<div align="justify">\1</div>',
            '/(?<!&lt;)&lt;paraindent.*&gt;(.*)&lt;\/paraindent&gt;/Uis' => '<blockquote>\1</blockquote>',
            '/(?<!&lt;)&lt;excerpt.*&gt;(.*)&lt;\/excerpt&gt;/Uis' => '<blockquote>\1</blockquote>',
        ], $text);
        $text = str_replace('&lt;&lt;', '&lt;', $text);
        $text = $this->replace(['/^ (.*) $/s' => '\1'], $text);
        $text = $this->textFilter->filter($text, 'linkurls');
        $text = str_replace(["\t", '  ', "\n "], ['        ', ' &nbsp;', "\n&nbsp;"], $text);
        if ($text[0] === ' ') {
            $text = '&nbsp;' . substr($text, 1);
        }

        return '<p class="fixed">' . nl2br($text) . '</p>';
    }

    /** @param array<int, string> $colors */
    private function colorize(array $colors): string
    {
        for ($i = 1; $i < 4; $i++) {
            $colors[$i] = sprintf('%02X', intdiv((int) hexdec($colors[$i]), 257));
        }

        return '<span style="color: #' . $colors[1] . $colors[2] . $colors[3] . '">' . $colors[4] . '</span>';
    }

    /** @param array<string, string> $patterns */
    private function replace(array $patterns, string $text): string
    {
        $result = preg_replace(array_keys($patterns), array_values($patterns), $text);
        if ($result === null) {
            throw new ViewerException('Unable to render enriched text markup.');
        }

        return $result;
    }
}
