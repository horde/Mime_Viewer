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

final readonly class RichTextFormatter implements MarkupTextFormatter
{
    public function __construct(
        private CharsetConverter $charsetConverter,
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

        $text = ' ' . $text . ' ';
        $text = $this->replaceOne('/<comment.*>.*<\/comment>/Uis', $text, '');
        $text = strip_tags(
            $text,
            '<bold><italic><fixed><smaller><bigger><underline><center><flushleft>'
                . '<flushright><indent><subscript><excerpt><paragraph><signature><lt><nl>',
        );
        $text = str_ireplace(['<lt>', "\r\n"], ['&lt;', ' '], $text);
        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $text = str_ireplace(['&lt;nl&gt;', '&lt;np&gt;'], ['<br />', '<p />'], $text);

        $text = $this->replaceMany([
            '/(?<!&lt;)&lt;bold.*&gt;(.*)&lt;\/bold&gt;/Uis' => '<span style="font-weight: bold">\1</span>',
            '/(?<!&lt;)&lt;italic.*&gt;(.*)&lt;\/italic&gt;/Uis' => '<span style="font-style: italic">\1</span>',
            '/(?<!&lt;)&lt;fixed.*&gt;(.*)&lt;\/fixed&gt;/Uis' => '<font face="fixed">\1</font>',
            '/(?<!&lt;)&lt;smaller.*&gt;(.*)&lt;\/smaller&gt;/Uis' => '<span style="font-size: smaller">\1</span>',
            '/(?<!&lt;)&lt;bigger.*&gt;(.*)&lt;\/bigger&gt;/Uis' => '<span style="font-size: larger">\1</span>',
            '/(?<!&lt;)&lt;underline.*&gt;(.*)&lt;\/underline&gt;/Uis' => '<span style="text-decoration: underline">\1</span>',
            '/(?<!&lt;)&lt;center.*&gt;(.*)&lt;\/center&gt;/Uis' => '<div align="center">\1</div>',
            '/(?<!&lt;)&lt;flushleft.*&gt;(.*)&lt;\/flushleft&gt;/Uis' => '<div align="left">\1</div>',
            '/(?<!&lt;)&lt;flushright.*&gt;(.*)&lt;\/flushright&gt;/Uis' => '<div align="right">\1</div>',
            '/(?<!&lt;)&lt;indent.*&gt;(.*)&lt;\/indent&gt;/Uis' => '<blockquote>\1</blockquote>',
            '/(?<!&lt;)&lt;excerpt.*&gt;(.*)&lt;\/excerpt&gt;/Uis' => '<cite>\1</cite>',
            '/(?<!&lt;)&lt;subscript.*&gt;(.*)&lt;\/subscript&gt;/Uis' => '<sub>\1</sub>',
            '/(?<!&lt;)&lt;superscript.*&gt;(.*)&lt;\/superscript&gt;/Uis' => '<sup>\1</sup>',
            '/(?<!&lt;)&lt;heading.*&gt;(.*)&lt;\/heading&gt;/Uis' => '<br /><div align="center" style="font-weight: bold">\1</div><br />',
            '/(?<!&lt;)&lt;footing.*&gt;(.*)&lt;\/footing&gt;/Uis' => '<br /><div align="center" style="font-weight: bold">\1</div><br />',
            '/(?<!&lt;)&lt;paragraph.*&gt;(.*)&lt;\/paragraph&gt;/Uis' => '<p>\1</p>',
            '/(?<!&lt;)&lt;signature.*&gt;(.*)&lt;\/signature&gt;/Uis' => '<address>\1</address>',
        ], $text);

        $text = substr($text, 1, -1);
        $text = str_replace(["\t", '  ', "\n "], ['        ', ' &nbsp;', "\n&nbsp;"], $text);
        if ($text !== '' && $text[0] === ' ') {
            $text = '&nbsp;' . substr($text, 1);
        }

        return '<p style="font-size:100%;font-family:Lucida Console,Courier,Courier New;">'
            . nl2br($text) . '</p>';
    }

    private function replaceOne(string $pattern, string $text, string $replacement): string
    {
        $result = preg_replace($pattern, $replacement, $text);
        if ($result === null) {
            throw new ViewerException('Unable to render rich text markup.');
        }

        return $result;
    }

    /** @param array<string, string> $patterns */
    private function replaceMany(array $patterns, string $text): string
    {
        $result = preg_replace(array_keys($patterns), array_values($patterns), $text);
        if ($result === null) {
            throw new ViewerException('Unable to render rich text markup.');
        }

        return $result;
    }
}
