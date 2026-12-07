<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.horde.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Driver;

use Horde\Mime\Part;

interface MarkupTextFormatter
{
    public function format(Part $part): string;
}
