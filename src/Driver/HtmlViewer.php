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
use Horde\Mime\Viewer\DriverCapabilities;
use Horde\Mime\Viewer\DriverOptions;
use Horde\Mime\Viewer\Exception\ViewerException;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\RenderResult;
use Horde\Mime\Viewer\RenderedPart;
use Horde\Mime\Viewer\RenderStatus;
use Horde\Mime\Viewer\Support\ExternalLinkRewriter;
use Horde\Mime\Viewer\Support\HtmlSanitizer;
use Horde\Mime\Viewer\Support\UriFactory;
use InvalidArgumentException;
use Psr\Http\Message\UriInterface;

final readonly class HtmlViewer implements Driver
{
    private const ALLOWED_LINK_SCHEMES = ['ftp', 'http', 'https', 'mailto', 'cid'];
    private const PHISHING_STYLE = 'padding:1px;margin-bottom:3px;font-size:90%;border:1px solid #800;background:#e81222;color:#fff !important;width:100%;';

    public function __construct(
        private HtmlSanitizer $sanitizer,
        private UriFactory $uriFactory,
        private ExternalLinkRewriter $linkRewriter,
    ) {}

    public function capabilities(): DriverCapabilities
    {
        return new DriverCapabilities(full: true, inline: true);
    }

    public function render(RenderRequest $request): RenderResult
    {
        if ($request->mode !== RenderMode::Full && $request->mode !== RenderMode::Inline) {
            throw new ViewerException('HTML rendering supports only full and inline modes.');
        }

        if (!class_exists(DOMDocument::class)) {
            throw new ViewerException('HTML rendering requires the DOM extension.');
        }

        $options = $this->options($request->options);
        $charset = $request->part->charset() ?? 'UTF-8';
        if (!preg_match('/\A[a-zA-Z0-9_-]+\z/', $charset)) {
            $charset = 'UTF-8';
        }

        $html = $this->sanitizer->sanitize(
            $request->part->bodyString(),
            $charset,
            $options->noPrefetch,
            stripStyles: $request->mode === RenderMode::Inline,
            stripStyleAttributes: false,
        );
        $document = new DOMDocument('1.0', 'UTF-8');
        if (!$document->loadHTML(
            $html,
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_HTML_NODEFDTD,
        )) {
            throw new ViewerException('Unable to parse sanitized HTML content.');
        }

        $statuses = $this->rewriteLinks($document, $options->checkPhishing);
        $data = $request->mode === RenderMode::Full
            ? $document->saveHTML()
            : $this->bodyHtml($document);
        if ($data === false) {
            throw new ViewerException('Unable to serialize rendered HTML content.');
        }

        return RenderResult::forPart(new RenderedPart(
            $request->mimeId,
            $data,
            'text/html; charset=UTF-8',
            $statuses,
        ));
    }

    private function options(DriverOptions $options): HtmlViewerOptions
    {
        if ($options instanceof HtmlViewerOptions) {
            return $options;
        }
        if ($options instanceof \Horde\Mime\Viewer\EmptyDriverOptions) {
            return new HtmlViewerOptions();
        }

        throw new ViewerException('HTML viewer received incompatible driver options.');
    }

    /** @return list<RenderStatus> */
    private function rewriteLinks(DOMDocument $document, bool $checkPhishing): array
    {
        $statuses = [];
        foreach ($document->getElementsByTagName('a') as $anchor) {
            if (!$anchor->hasAttribute('href')) {
                continue;
            }

            $href = trim($anchor->getAttribute('href'));
            while (str_starts_with($href, '%20')) {
                $href = substr($href, 3);
            }

            try {
                $uri = $this->uriFactory->create($href);
            } catch (InvalidArgumentException) {
                $anchor->removeAttribute('href');
                continue;
            }

            if (!$this->isAllowed($uri)) {
                $anchor->removeAttribute('href');
                continue;
            }

            if ($checkPhishing && $this->isPotentialPhishingLink($uri, $anchor->textContent)) {
                $anchor->setAttribute('style', self::PHISHING_STYLE);
                $statuses[] = new RenderStatus(
                    'warning',
                    null,
                    ['A link destination does not match its displayed address.'],
                );
            }

            if (in_array($uri->getScheme(), ['ftp', 'http', 'https'], true)) {
                $uri = $this->linkRewriter->rewrite($uri);
            }

            if ($this->isAllowed($uri)) {
                $anchor->setAttribute('href', (string) $uri);
            } else {
                $anchor->removeAttribute('href');
            }
        }

        return $statuses;
    }

    private function isAllowed(UriInterface $uri): bool
    {
        return $uri->getScheme() === ''
            || in_array(strtolower($uri->getScheme()), self::ALLOWED_LINK_SCHEMES, true);
    }

    private function isPotentialPhishingLink(UriInterface $target, string $label): bool
    {
        $label = trim($label);
        if ($label === '' || preg_match('/\s/', $label)) {
            return false;
        }

        if (!preg_match('/\A[a-z][a-z0-9+.-]*:/i', $label)) {
            if (!str_contains($label, '.')) {
                return false;
            }
            $label = 'https://' . $label;
        }

        try {
            $displayed = $this->uriFactory->create($label);
        } catch (InvalidArgumentException) {
            return false;
        }

        if (
            !in_array(strtolower($target->getScheme()), ['ftp', 'http', 'https'], true)
            || $target->getHost() === ''
            || $displayed->getHost() === ''
        ) {
            return false;
        }

        $targetHost = strtolower($target->getHost());
        $displayedHost = strtolower($displayed->getHost());
        if ($targetHost === $displayedHost) {
            return false;
        }

        $targetLabels = explode('.', $targetHost);
        $displayedLabels = explode('.', $displayedHost);

        return implode('.', array_slice($targetLabels, -2))
            !== implode('.', array_slice($displayedLabels, -2));
    }

    private function bodyHtml(DOMDocument $document): string
    {
        $bodies = $document->getElementsByTagName('body');
        $body = $bodies->item(0);
        if ($body === null) {
            throw new ViewerException('Sanitized HTML has no body element.');
        }

        $html = '';
        foreach ($body->childNodes as $child) {
            $part = $document->saveHTML($child);
            if ($part === false) {
                throw new ViewerException('Unable to serialize an HTML body node.');
            }
            $html .= $part;
        }

        return $html;
    }
}
