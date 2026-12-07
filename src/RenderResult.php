<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer;

final readonly class RenderResult
{
    /** @var array<string, RenderedPart> */
    public array $parts;

    /** @param list<mixed> $parts */
    public function __construct(array $parts)
    {
        $indexed = [];
        foreach ($parts as $part) {
            if (!$part instanceof RenderedPart) {
                throw new Exception\ViewerException('Render results must contain RenderedPart objects.');
            }
            if (isset($indexed[$part->mimeId])) {
                throw new Exception\ViewerException('A render result cannot contain duplicate MIME identifiers.');
            }

            $indexed[$part->mimeId] = $part;
        }

        $this->parts = $indexed;
    }

    public static function forPart(RenderedPart $part): self
    {
        return new self([$part]);
    }
}
