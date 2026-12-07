<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Driver;

interface PackageInformationProvider
{
    /**
     * Return package metadata as plain text.
     *
     * Implementations must not interpolate package data into shell commands.
     *
     * @throws \Horde\Mime\Viewer\Exception\ViewerException
     */
    public function describe(string $package, PackageFormat $format): string;
}
