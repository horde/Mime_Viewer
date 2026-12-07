<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.horde.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer;

use Horde\Mime\Part;

final readonly class RenderRequest
{
    public function __construct(
        public Part $part,
        public RenderMode $mode = RenderMode::Full,
        public string $mimeId = '1',
        public DriverOptions $options = new EmptyDriverOptions(),
        public ?NestedPartRenderer $nestedRenderer = null,
        public ?string $mediaTypeOverride = null,
    ) {
        if ($mimeId === '') {
            throw new Exception\ViewerException('A MIME identifier cannot be empty.');
        }
    }

    public function withNestedRenderer(NestedPartRenderer $renderer): self
    {
        return new self(
            $this->part,
            $this->mode,
            $this->mimeId,
            $this->options,
            $renderer,
            $this->mediaTypeOverride,
        );
    }

    public function withMediaTypeOverride(string $mediaType): self
    {
        return new self(
            $this->part,
            $this->mode,
            $this->mimeId,
            $this->options,
            $this->nestedRenderer,
            $mediaType,
        );
    }
}
