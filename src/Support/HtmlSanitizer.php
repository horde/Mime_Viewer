<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.horde.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Support;

interface HtmlSanitizer
{
    public function sanitize(
        string $html,
        string $charset,
        bool $noPrefetch,
        bool $stripStyles = true,
        bool $stripStyleAttributes = true,
    ): string;
}
