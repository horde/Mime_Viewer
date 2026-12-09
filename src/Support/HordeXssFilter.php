<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Support;

use DOMComment;
use DOMDocument;
use DOMElement;
use Horde\Text\Filter\Filter\Xss;
use Horde\Util\Domhtml;

final class HordeXssFilter extends Xss
{
    public function sanitize(
        string $html,
        string $charset,
        bool $noPrefetch,
        bool $stripStyles = true,
        bool $stripStyleAttributes = true,
    ): string {
        $this->params['charset'] = $charset;
        $this->params['noprefetch'] = $noPrefetch;
        $this->params['strip_styles'] = $stripStyles;
        $this->params['strip_style_attributes'] = $stripStyleAttributes;
        $dom = new Domhtml($html, $charset);

        // The upstream iterator yields its DOMDocument before the DOM nodes.
        foreach ($dom as $node) {
            if ($node instanceof DOMDocument) {
                continue;
            }
            if ($node instanceof DOMElement || $node instanceof DOMComment) {
                $this->processNode($node);
            }
        }

        if ($noPrefetch) {
            $meta = $dom->dom->createElement('meta');
            $meta->setAttribute('http-equiv', 'x-dns-prefetch-control');
            $meta->setAttribute('content', 'off');
            $dom->getHead()->appendChild($meta);
        }

        return $dom->returnHtml(['charset' => 'UTF-8']);
    }
}
