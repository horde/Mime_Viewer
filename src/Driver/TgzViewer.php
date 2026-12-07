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
use Horde\Compress\Exception as CompressException;
use Horde\Mime\Viewer\DriverCapabilities;
use Horde\Mime\Viewer\Exception\UnsupportedRenderModeException;
use Horde\Mime\Viewer\Exception\ViewerException;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\RenderResult;
use Horde\Mime\Viewer\RenderedPart;

final readonly class TgzViewer implements Driver
{
    public function __construct(
        private CompressorInterface $gzipDecoder,
        private CompressorInterface $tarDecoder,
        private ArchiveInfoFormatter $formatter,
    ) {}

    public function capabilities(): DriverCapabilities
    {
        return new DriverCapabilities(info: true, compressed: true);
    }

    public function render(RenderRequest $request): RenderResult
    {
        if ($request->mode !== RenderMode::Info) {
            throw new UnsupportedRenderModeException('Tar archives only support information rendering.');
        }

        $archiveData = $request->part->bodyString();
        $tarData = $archiveData;
        $wasGzipped = false;
        try {
            $tarData = $this->decompressGzip($archiveData);
            $wasGzipped = true;
        } catch (CompressException) {
            // Plain tar archives are also handled by this viewer.
        }

        try {
            $entries = $this->tarDecoder->decompress($tarData);
        } catch (CompressException $exception) {
            if (!$wasGzipped) {
                throw new ViewerException('Unable to read the tar archive.', 0, $exception);
            }

            try {
                $entries = $this->tarDecoder->decompress(
                    $this->decompressGzip($tarData),
                );
            } catch (CompressException $nestedException) {
                throw new ViewerException('Unable to read the compressed tar archive.', 0, $nestedException);
            }
        }

        $archiveEntries = [];
        foreach ($entries as $entry) {
            if (
                !isset($entry['name'], $entry['size'], $entry['date'])
                || !is_string($entry['name'])
                || !is_numeric($entry['size'])
                || !is_numeric($entry['date'])
                || (array_key_exists('attr', $entry) && $entry['attr'] !== null && !is_string($entry['attr']))
            ) {
                throw new ViewerException('The tar decoder returned an invalid archive entry.');
            }

            $size = (int) $entry['size'];
            $archiveEntries[] = new ArchiveEntry(
                $entry['name'],
                $size,
                null,
                (int) $entry['date'],
                '',
                is_string($entry['attr'] ?? null) ? $entry['attr'] : '',
            );
        }

        return RenderResult::forPart(new RenderedPart(
            $request->mimeId,
            $this->formatter->format(
                $request->part->filename() ?: 'unnamed',
                strlen($archiveData),
                $archiveEntries,
                false,
            ),
            'text/html; charset=UTF-8',
            compressed: $wasGzipped,
        ));
    }

    private function decompressGzip(string $data): string
    {
        $files = $this->gzipDecoder->decompress($data);
        $payload = $files[0]['data'] ?? null;
        if (!is_string($payload)) {
            throw new ViewerException('The gzip decoder returned an invalid archive payload.');
        }

        return $payload;
    }
}
