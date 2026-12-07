<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.horde.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer;

final readonly class RenderStatus
{
    /** @param list<string> $text */
    public function __construct(
        public string $class,
        public ?string $image,
        public array $text,
    ) {}
}
