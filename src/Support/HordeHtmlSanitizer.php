<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Support;

final readonly class HordeHtmlSanitizer implements HtmlSanitizer
{
    public function __construct(
        private TextFilter $textFilter,
    ) {}

    public function sanitize(
        string $html,
        string $charset,
        bool $noPrefetch,
        bool $stripStyles = true,
        bool $stripStyleAttributes = true,
    ): string {
        $cleaned = $this->textFilter->filter($html, 'Cleanhtml', [
            'charset' => $charset,
        ]);

        return (new HordeXssFilter())->sanitize(
            $cleaned,
            $charset,
            $noPrefetch,
            $stripStyles,
            $stripStyleAttributes,
        );
    }
}
