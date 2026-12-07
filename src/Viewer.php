<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.horde.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer;

use Horde\Mime\Viewer\Exception\UnsupportedRenderModeException;
use Horde\Mime\Viewer\Exception\ViewerException;
use Horde\Mime\Viewer\Driver\EmbeddedPartProvider;
use Horde\Mime\Viewer\Registry\DriverRegistry;
use Horde\Mime\Part;

final readonly class Viewer implements NestedPartRenderer
{
    public function __construct(
        private DriverRegistry $registry,
    ) {}

    public function canRender(RenderRequest $request): bool
    {
        $capabilities = $this->registry
            ->resolve($request->mediaTypeOverride ?? $request->part->fullType())
            ->capabilities();

        if (!$capabilities->supports($request->mode)) {
            return false;
        }

        if (
            $request->mode === RenderMode::Inline
            && $request->part->contentDisposition()?->isAttachment() === true
            && !$capabilities->forceInline
        ) {
            return false;
        }

        return true;
    }

    public function render(RenderRequest $request): RenderResult
    {
        $driver = $this->registry->resolve($request->mediaTypeOverride ?? $request->part->fullType());
        if (!$this->canRender($request)) {
            throw new UnsupportedRenderModeException(
                'The selected MIME viewer cannot render ' . $request->part->fullType()
                . ' in ' . $request->mode->value . ' mode.',
            );
        }

        $request = $request->nestedRenderer === null
            ? $request->withNestedRenderer($this)
            : $request;

        return $driver->render($request);
    }

    public function embeddedParts(RenderRequest $request): ?Part
    {
        $driver = $this->registry
            ->resolve($request->mediaTypeOverride ?? $request->part->fullType());
        if (!$driver->capabilities()->embeddedMimeParts) {
            return null;
        }
        if (!$driver instanceof EmbeddedPartProvider) {
            throw new ViewerException('The selected driver declares embedded parts but cannot provide them.');
        }

        $request = $request->nestedRenderer === null
            ? $request->withNestedRenderer($this)
            : $request;

        return $driver->embeddedParts($request);
    }
}
