<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Support;

use Horde\Util\HordeString;

final class HordeCharsetConverter implements CharsetConverter
{
    public function convert(string $value, string $from, string $to): string
    {
        return HordeString::convertCharset($value, $from, $to);
    }
}
