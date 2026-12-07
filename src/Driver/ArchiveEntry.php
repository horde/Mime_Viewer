<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Driver;

use Horde\Mime\Viewer\Exception\ViewerException;

final readonly class ArchiveEntry
{
    public function __construct(
        public string $name,
        public int $size,
        public ?int $compressedSize,
        public int $modifiedAt,
        public string $method,
        public string $attributes,
    ) {}

    /** @param array<string, mixed> $entry */
    public static function fromDecoderResult(array $entry): self
    {
        if (
            !isset($entry['name'], $entry['size'], $entry['csize'], $entry['date'], $entry['method'], $entry['attr'])
            || !is_string($entry['name'])
            || !is_numeric($entry['size'])
            || !is_numeric($entry['csize'])
            || !is_numeric($entry['date'])
            || !is_string($entry['method'])
            || !is_string($entry['attr'])
        ) {
            throw new ViewerException('The archive decoder returned an invalid archive entry.');
        }

        return new self(
            $entry['name'],
            (int) $entry['size'],
            (int) $entry['csize'],
            (int) $entry['date'],
            $entry['method'],
            $entry['attr'],
        );
    }

    public function compressionRatio(): ?float
    {
        if ($this->compressedSize === null) {
            return null;
        }

        return $this->size === 0 ? 0.0 : 100 * ($this->compressedSize / $this->size);
    }
}
