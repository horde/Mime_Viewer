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

final readonly class BinaryViewer implements Driver
{
    public function __construct(
        private DriverCapabilities $driverCapabilities = new DriverCapabilities(full: true),
    ) {}

    public function capabilities(): DriverCapabilities
    {
        return $this->driverCapabilities;
    }

    public function render(RenderRequest $request): RenderResult
    {
        return RenderResult::forPart(new RenderedPart(
            $request->mimeId,
            $request->part->bodyString(),
            $request->part->fullType(),
        ));
    }
}
