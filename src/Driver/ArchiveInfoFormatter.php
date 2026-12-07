<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Driver;

use Horde\Translation\Handler;

final class ArchiveInfoFormatter
{
    public function __construct(
        private readonly Handler $translation,
    ) {}

    /** @param list<ArchiveEntry> $entries */
    public function format(
        string $archiveName,
        int $archiveSize,
        array $entries,
        bool $showCompressionDetails = true,
    ): string {
        $fileCount = count($entries);
        $fileCountLabel = sprintf(
            $this->translation->ngettext('File Count: %d file', 'File Count: %d files', $fileCount),
            $fileCount,
        );
        $html = '<section class="mime-viewer-archive"><p>'
            . self::escape($this->translation->t('Archive Name')) . ': ' . self::escape($archiveName) . '<br>'
            . self::escape($this->translation->t('Archive File Size')) . ': ' . $archiveSize . ' bytes<br>'
            . self::escape($fileCountLabel) . '</p><table><thead><tr><th>'
            . self::escape($this->translation->t('File Name')) . '</th><th>'
            . self::escape($this->translation->t('Attributes')) . '</th><th>'
            . self::escape($this->translation->t('Size')) . '</th><th>'
            . self::escape($this->translation->t('Modified Date')) . '</th>';

        if ($showCompressionDetails) {
            $html .= '<th>' . self::escape($this->translation->t('Method')) . '</th><th>'
                . self::escape($this->translation->t('Ratio')) . '</th>';
        }

        $html .= '</tr></thead><tbody>';

        foreach ($entries as $entry) {
            $html .= '<tr><td>' . self::escape($entry->name) . '</td>'
                . '<td>' . self::escape($entry->attributes) . '</td>'
                . '<td>' . $entry->size . '</td>'
                . '<td>' . gmdate('Y-m-d H:i', $entry->modifiedAt) . '</td>';

            if ($showCompressionDetails) {
                $ratio = $entry->compressionRatio();
                $html .= '<td>' . self::escape($entry->method) . '</td><td>'
                    . ($ratio === null ? '' : number_format($ratio, 1, '.', '') . '%')
                    . '</td>';
            }

            $html .= '</tr>';
        }

        return $html . '</tbody></table></section>';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
