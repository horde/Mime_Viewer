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
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\RenderResult;
use Horde\Mime\Viewer\RenderedPart;

final readonly class PlainTextViewer implements Driver
{
    public function __construct(
        private PlainTextFormatting $formatter,
    ) {}

    public function capabilities(): DriverCapabilities
    {
        return new DriverCapabilities(full: true, inline: true);
    }

    public function render(RenderRequest $request): RenderResult
    {
        return RenderResult::forPart(new RenderedPart(
            $request->mimeId,
            $this->formatter->format($request->part, $request->mode),
            'text/html; charset=UTF-8',
        ));
    }
}
