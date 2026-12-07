<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.horde.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer;

final readonly class DriverCapabilities
{
    public function __construct(
        public bool $full = false,
        public bool $inline = false,
        public bool $info = false,
        public bool $raw = false,
        public bool $forceInline = false,
        public bool $embeddedMimeParts = false,
        public bool $compressed = false,
    ) {}

    public function supports(RenderMode $mode): bool
    {
        return match ($mode) {
            RenderMode::Full => $this->full,
            RenderMode::Inline => $this->inline,
            RenderMode::Info => $this->info,
            RenderMode::Raw => $this->raw,
        };
    }
}
