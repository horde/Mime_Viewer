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
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderResult;
use Horde\Mime\Viewer\RenderedPart;

final class DefaultViewer implements Driver
{
    public function capabilities(): DriverCapabilities
    {
        return new DriverCapabilities(raw: true);
    }

    public function render(RenderRequest $request): RenderResult
    {
        if ($request->mode !== RenderMode::Raw) {
            throw new UnsupportedRenderModeException('The default MIME viewer only supports raw rendering.');
        }

        return RenderResult::forPart(new RenderedPart(
            $request->mimeId,
            $request->part->bodyString(),
            'application/octet-stream',
        ));
    }
}
