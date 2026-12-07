<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Support;

interface TextFilter
{
    /**
     * @param array<string>|string $filters
     * @param array<mixed> $params
     */
    public function filter(string $text, array|string $filters = [], array $params = []): string;
}
