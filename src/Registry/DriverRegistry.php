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

final readonly class DriverRegistry
{
    /** @var list<DriverRegistration> */
    private array $registrations;

    /**
     * @param list<mixed> $registrations
     */
    public function __construct(
        array $registrations,
        private Driver $defaultDriver,
    ) {
        $validated = [];
        foreach ($registrations as $registration) {
            if (!$registration instanceof DriverRegistration) {
                throw new ViewerException('Driver registries require DriverRegistration entries.');
            }
            $validated[] = $registration;
        }
        $this->registrations = $validated;
    }

    public function resolve(string $mediaType): Driver
    {
        $best = null;
        foreach ($this->registrations as $registration) {
            if (!$registration->pattern->matches($mediaType)) {
                continue;
            }

            if (
                $best === null
                || $registration->pattern->specificity() > $best->pattern->specificity()
                || (
                    $registration->pattern->specificity() === $best->pattern->specificity()
                    && $registration->priority > $best->priority
                )
            ) {
                $best = $registration;
                continue;
            }

            if (
                $registration->pattern->specificity() === $best->pattern->specificity()
                && $registration->priority === $best->priority
            ) {
                throw new ViewerException('Ambiguous MIME viewer registrations for ' . $mediaType . '.');
            }
        }

        return $best === null ? $this->defaultDriver : $best->driver;
    }

    /** @return list<DriverRegistration> */
    public function registrations(): array
    {
        return $this->registrations;
    }

    public function defaultDriver(): Driver
    {
        return $this->defaultDriver;
    }
}
