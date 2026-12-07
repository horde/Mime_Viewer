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

final class ImageViewer implements Driver
{
    public function capabilities(): DriverCapabilities
    {
        return new DriverCapabilities(full: true);
    }

    public function render(RenderRequest $request): RenderResult
    {
        $type = match ($request->part->fullType()) {
            'image/jpg', 'image/pjpeg' => 'image/jpeg',
            'image/x-png' => 'image/png',
            'image/svg+xml' => 'application/octet-stream',
            default => $request->part->fullType(),
        };

        return RenderResult::forPart(new RenderedPart(
            $request->mimeId,
            $request->part->bodyString(),
            $type,
            compressed: in_array($request->part->fullType(), ['image/gif', 'image/jpeg', 'image/jpg', 'image/pjpeg', 'image/png', 'image/x-png'], true),
        ));
    }
}
