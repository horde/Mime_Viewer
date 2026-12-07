<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Driver;

use DOMDocument;
use DOMNode;
use Horde\Mime\Viewer\DriverCapabilities;
use Horde\Mime\Viewer\Exception\ViewerException;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\RenderResult;
use Horde\Mime\Viewer\RenderedPart;
use Horde\Mime\Viewer\Support\HtmlSanitizer;
use Horde\Mime\Viewer\Support\UriFactory;
use InvalidArgumentException;
use Psr\Http\Message\UriInterface;

final readonly class SmilViewer implements Driver
{
    public function __construct(
        private HtmlSanitizer $sanitizer,
        private UriFactory $uriFactory,
    ) {}

    public function capabilities(): DriverCapabilities
    {
        return new DriverCapabilities(full: true, inline: true);
    }

    public function render(RenderRequest $request): RenderResult
    {
        if ($request->mode !== RenderMode::Full && $request->mode !== RenderMode::Inline) {
            throw new ViewerException('SMIL rendering supports only full and inline modes.');
        }

        $document = new DOMDocument();
        if (!$document->loadXML(
            $request->part->bodyString(),
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NOBLANKS,
        )) {
            throw new ViewerException('Unable to parse the SMIL document.');
        }
        if ($document->documentElement === null) {
            throw new ViewerException('The SMIL document has no root element.');
        }

        $html = $this->renderNode($document->documentElement);
        if ($request->mode === RenderMode::Full) {
            $html = '<html><body>' . $html . '</body></html>';
        }
        $html = $this->sanitizer->sanitize($html, 'UTF-8', true);

        return RenderResult::forPart(new RenderedPart(
            $request->mimeId,
            $html,
            'text/html; charset=UTF-8',
        ));
    }

    private function renderNode(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            $text = trim($node->nodeValue ?? '');

            return $text === '' ? '' : ' ' . self::escape($text);
        }

        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return '';
        }

        if (strtoupper($node->localName ?? $node->nodeName) === 'IMG') {
            $source = $node->attributes->getNamedItem('src')?->nodeValue;
            if ($source === null || !$this->isSafeImageReference($source)) {
                return '';
            }

            return '<img src="' . self::escape($source) . '">';
        }

        $html = '';
        foreach ($node->childNodes as $child) {
            $html .= $this->renderNode($child);
        }

        return $html;
    }

    private function isSafeImageReference(string $source): bool
    {
        try {
            $uri = $this->uriFactory->create(trim($source));
        } catch (InvalidArgumentException) {
            return false;
        }

        if ($uri->getScheme() === 'cid') {
            return $uri->getHost() === '' && $uri->getPath() !== '';
        }

        if ($uri->getScheme() !== '' || $uri->getHost() !== '' || str_contains($uri->getPath(), '\\')) {
            return false;
        }

        $path = $uri->getPath();
        if ($path === '' || str_starts_with($path, '/')) {
            return false;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                return false;
            }
        }

        return true;
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
