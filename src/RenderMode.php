<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.horde.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer;

enum RenderMode: string
{
    case Full = 'full';
    case Inline = 'inline';
    case Info = 'info';
    case Raw = 'raw';
}
