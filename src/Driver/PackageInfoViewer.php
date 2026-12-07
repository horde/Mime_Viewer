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

final readonly class PackageInfoViewer implements Driver
{
    public function __construct(
        private PackageInformationProvider $provider,
        private PackageFormat $format,
    ) {}

    public function capabilities(): DriverCapabilities
    {
        return new DriverCapabilities(info: true, compressed: true);
    }

    public function render(RenderRequest $request): RenderResult
    {
        if ($request->mode !== RenderMode::Info) {
            throw new UnsupportedRenderModeException('Package viewers only support information rendering.');
        }

        $description = $this->provider->describe($request->part->bodyString(), $this->format);
        $html = '<pre>' . htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>';

        return RenderResult::forPart(new RenderedPart(
            $request->mimeId,
            $html,
            'text/html; charset=UTF-8',
            compressed: true,
        ));
    }
}
