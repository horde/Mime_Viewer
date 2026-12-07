<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Registry;

use Horde\Mime\Viewer\Driver\Driver;
use Horde\Mime\Viewer\Exception\ViewerException;

final class DriverRegistryBuilder
{
    /** @var list<DriverRegistration> */
    private array $registrations = [];

    private ?Driver $defaultDriver = null;

    public function __construct(?DriverRegistry $baseRegistry = null)
    {
        if ($baseRegistry !== null) {
            $this->registrations = $baseRegistry->registrations();
            $this->defaultDriver = $baseRegistry->defaultDriver();
        }
    }

    public function register(
        MimeTypePattern $pattern,
        Driver $driver,
        int $priority = 0,
    ): self {
        if ($pattern->value === '*/*') {
            throw new ViewerException('Use setDefault() to register the fallback driver.');
        }

        $this->registrations[] = new DriverRegistration($pattern, $driver, $priority);

        return $this;
    }

    public function setDefault(Driver $driver): self
    {
        $this->defaultDriver = $driver;

        return $this;
    }

    public function build(): DriverRegistry
    {
        if ($this->defaultDriver === null) {
            throw new ViewerException('A default MIME viewer driver must be configured.');
        }

        $seen = [];
        foreach ($this->registrations as $registration) {
            $key = $registration->pattern->value . ':' . $registration->priority;
            if (isset($seen[$key])) {
                throw new ViewerException(
                    'Duplicate MIME viewer registration for ' . $registration->pattern->value
                    . ' at priority ' . $registration->priority . '.',
                );
            }
            $seen[$key] = true;
        }

        return new DriverRegistry($this->registrations, $this->defaultDriver);
    }
}
