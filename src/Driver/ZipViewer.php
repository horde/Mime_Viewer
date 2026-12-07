<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Driver;

use Horde\Compress\CompressorInterface;
use Horde\Compress\Driver\Zip;
use Horde\Compress\Exception as CompressException;
use Horde\Mime\Viewer\DriverCapabilities;
use Horde\Mime\Viewer\Exception\UnsupportedRenderModeException;
use Horde\Mime\Viewer\Exception\ViewerException;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\RenderResult;
use Horde\Mime\Viewer\RenderedPart;

final readonly class ZipViewer implements Driver
{
    public function __construct(
        private CompressorInterface $decoder,
        private ArchiveInfoFormatter $formatter,
    ) {}

    public function capabilities(): DriverCapabilities
    {
        return new DriverCapabilities(info: true, compressed: true);
    }

    public function render(RenderRequest $request): RenderResult
    {
        if ($request->mode !== RenderMode::Info) {
            throw new UnsupportedRenderModeException('ZIP archives only support information rendering.');
        }

        try {
            $entries = $this->decoder->decompress(
                $request->part->bodyString(),
                ['action' => Zip::ZIP_LIST],
            );
        } catch (CompressException $exception) {
            throw new ViewerException('Unable to read the ZIP archive.', 0, $exception);
        }

        $archiveEntries = [];
        foreach ($entries as $entry) {
            $archiveEntries[] = ArchiveEntry::fromDecoderResult($entry);
        }

        return RenderResult::forPart(new RenderedPart(
            $request->mimeId,
            $this->formatter->format(
                $request->part->filename() ?: 'unnamed',
                strlen($request->part->bodyString()),
                $archiveEntries,
            ),
            'text/html; charset=UTF-8',
            compressed: true,
        ));
    }
}
