<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Driver;

interface DocumentConverter
{
    /**
     * Convert a document to HTML.
     *
     * Implementations must execute converters without interpolating document
     * data into shell commands and should apply appropriate resource limits.
     *
     * @throws \Horde\Mime\Viewer\Exception\ViewerException
     */
    public function toHtml(string $document, DocumentFormat $format): string;
}
