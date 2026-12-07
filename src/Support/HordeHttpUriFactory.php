<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Support;

use Horde\Http\Uri;
use Psr\Http\Message\UriInterface;

final class HordeHttpUriFactory implements UriFactory
{
    public function create(string $uri): UriInterface
    {
        return new Uri($uri);
    }
}
