<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.horde.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer;

final readonly class RenderedPart
{
    /** @var list<RenderStatus> */
    public array $status;

    /** @param list<mixed> $status */
    public function __construct(
        public string $mimeId,
        public string $data,
        public string $mediaType,
        array $status = [],
        public bool $compressed = false,
    ) {
        if ($mimeId === '' || $mediaType === '') {
            throw new Exception\ViewerException('Rendered MIME identifiers and media types must not be empty.');
        }

        $validatedStatus = [];
        foreach ($status as $item) {
            if (!$item instanceof RenderStatus) {
                throw new Exception\ViewerException('Rendered part status entries must be RenderStatus objects.');
            }
            $validatedStatus[] = $item;
        }
        $this->status = $validatedStatus;
    }
}
