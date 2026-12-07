<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Support;

use Horde\Text\Filter\TextFilter as HordeTextFilterEngine;

final class HordeTextFilter implements TextFilter
{
    public function filter(string $text, array|string $filters = [], array $params = []): string
    {
        return HordeTextFilterEngine::filter($text, $filters, $params);
    }
}
