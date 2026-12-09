<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Driver;

use Horde\Mime\Viewer\DriverCapabilities;
use Horde\Mime\Viewer\Exception\UnsupportedRenderModeException;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\RenderResult;
use Horde\Mime\Viewer\RenderedPart;
use Horde\Mime\Viewer\Support\HtmlSanitizer;

final readonly class DocumentConverterViewer implements Driver
{
    public function __construct(
        private DocumentConverter $converter,
        private DocumentFormat $format,
        private HtmlSanitizer $sanitizer,
    ) {}

    public function capabilities(): DriverCapabilities
    {
        return new DriverCapabilities(full: true);
    }

    public function render(RenderRequest $request): RenderResult
    {
        if ($request->mode !== RenderMode::Full) {
            throw new UnsupportedRenderModeException('Document conversion only supports full rendering.');
        }

        $html = $this->sanitizer->sanitize(
            $this->converter->toHtml($request->part->bodyString(), $this->format),
            'UTF-8',
            false,
        );

        return RenderResult::forPart(new RenderedPart(
            $request->mimeId,
            $html,
            'text/html; charset=UTF-8',
        ));
    }
}
