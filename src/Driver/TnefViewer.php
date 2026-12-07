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
use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Magic;
use Horde\Mime\Part;
use Horde\Mime\Viewer\DriverCapabilities;
use Horde\Mime\Viewer\Exception\UnsupportedRenderModeException;
use Horde\Mime\Viewer\Exception\ViewerException;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\RenderResult;

final readonly class TnefViewer implements Driver, EmbeddedPartProvider
{
    public function __construct(
        private CompressorInterface $decoder,
    ) {}

    public function capabilities(): DriverCapabilities
    {
        return new DriverCapabilities(
            inline: true,
            forceInline: true,
            embeddedMimeParts: true,
            compressed: true,
        );
    }

    public function render(RenderRequest $request): RenderResult
    {
        if ($request->mode === RenderMode::Inline) {
            return new RenderResult([]);
        }

        throw new UnsupportedRenderModeException('TNEF parts are rendered through their embedded MIME parts.');
    }

    public function embeddedParts(RenderRequest $request): ?Part
    {
        try {
            $files = $this->decoder->decompress($request->part->bodyString());
        } catch (CompressException $exception) {
            throw new ViewerException('Unable to decode the TNEF attachment.', 0, $exception);
        }

        if ($files === []) {
            return null;
        }

        $children = [];
        foreach ($files as $file) {
            if (
                !isset($file['name'], $file['stream'])
                || !is_string($file['name'])
                || !is_string($file['stream'])
            ) {
                throw new ViewerException('The TNEF decoder returned an invalid attachment.');
            }

            $type = is_string($file['type'] ?? null) ? $file['type'] : '';
            $subType = is_string($file['subtype'] ?? null) ? $file['subtype'] : '';
            $mediaType = ($type !== '' && $subType !== '')
                ? strtolower($type . '/' . $subType)
                : 'application/octet-stream';

            if (in_array($mediaType, ['application/octet-stream', 'application/base64'], true)) {
                $mediaType = Magic::filenameToMime($file['name']);
            }

            $disposition = str_starts_with($mediaType, 'text/')
                ? 'inline'
                : 'attachment';
            $headers = (new HeaderCollection())
                ->withRaw('Content-Type', $mediaType)
                ->withRaw(
                    'Content-Disposition',
                    $disposition . '; filename="' . addcslashes($file['name'], '"\\') . '"',
                )
                ->withRaw('Content-Description', $file['name']);

            $children[] = new Part(headers: $headers, body: $file['stream']);
        }

        $headers = (new HeaderCollection())->withRaw('Content-Type', 'multipart/mixed');

        return new Part(headers: $headers, children: $children);
    }
}
