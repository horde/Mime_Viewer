<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Driver;

enum DocumentFormat: string
{
    case MsExcel = 'ms-excel';
    case MsPowerPoint = 'ms-powerpoint';
    case MsWord = 'ms-word';
    case OpenDocument = 'open-document';
    case Rtf = 'rtf';
    case WordPerfect = 'wordperfect';
}
