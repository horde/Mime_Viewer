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
use Horde\Mime\Viewer\Exception\ViewerException;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\RenderResult;

final class SecurityViewer implements Driver
{
    public function capabilities(): DriverCapabilities
    {
        return new DriverCapabilities(full: true, inline: true, info: true, raw: true);
    }

    public function render(RenderRequest $request): RenderResult
    {
        if ($request->nestedRenderer === null) {
            throw new ViewerException('Secure multipart rendering requires a nested part renderer.');
        }

        $protocol = $request->part->contentType()->param('protocol');
        if ($protocol === null || $protocol === '') {
            throw new ViewerException('Secure multipart is missing its protocol type.');
        }

        return $request->nestedRenderer->render(
            $request->withMediaTypeOverride(strtolower($protocol)),
        );
    }
}
