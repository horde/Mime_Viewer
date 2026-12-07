<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.horde.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Driver;

use Horde\Mime\Viewer\DriverCapabilities;
use Horde\Mime\Viewer\RenderMode;
use Horde\Mime\Viewer\RenderRequest;
use Horde\Mime\Viewer\RenderResult;
use Horde\Mime\Viewer\RenderedPart;

final class SyntaxHighlighterViewer implements Driver
{
    private const LANGUAGES = [
        'application/javascript' => 'js',
        'application/x-javascript' => 'js',
        'application/x-extension-javascript' => 'js',
        'application/x-extension-js' => 'js',
        'application/x-perl' => 'perl',
        'application/x-extension-pl' => 'perl',
        'application/x-php' => 'php',
        'application/x-extension-php' => 'php',
        'application/x-extension-php3' => 'php',
        'application/x-extension-phps' => 'php',
        'application/x-extension-php3s' => 'php',
        'application/x-httpd-php' => 'php',
        'application/x-httpd-php3' => 'php',
        'application/x-httpd-phps' => 'php',
        'application/x-python' => 'python',
        'application/x-ruby' => 'ruby',
        'application/x-sh' => 'bash',
        'application/x-shellscript' => 'bash',
        'application/x-extension-bash' => 'bash',
        'application/x-extension-sh' => 'bash',
        'application/xml' => 'xml',
        'text/xml' => 'xml',
        'text/xslt' => 'xml',
        'text/html' => 'xml',
        'text/xhtml' => 'xml',
        'application/xhtml' => 'xml',
        'application/x-vnd.kolab.contact' => 'xml',
        'application/x-vnd.kolab.contact.distlist' => 'xml',
        'application/x-vnd.kolab.event' => 'xml',
        'application/x-vnd.kolab.h-ledger' => 'xml',
        'application/x-vnd.kolab.h-prefs' => 'xml',
        'application/x-vnd.kolab.note' => 'xml',
        'application/x-vnd.kolab.task' => 'xml',
        'text/css' => 'css',
        'application/x-extension-css' => 'css',
        'text/diff' => 'diff',
        'text/x-diff' => 'diff',
        'text/x-patch' => 'diff',
        'text/cpp' => 'cpp',
        'text/x-c++' => 'cpp',
        'text/x-c++src' => 'cpp',
        'text/x-c++hdr' => 'cpp',
        'text/x-c' => 'cpp',
        'text/x-chdr' => 'cpp',
        'text/x-csrc' => 'cpp',
        'text/x-java' => 'java',
        'text/x-sql' => 'sql',
        'application/x-extension-cs' => 'csharp',
        'application/x-extension-vb' => 'vb',
        'application/x-extension-vba' => 'vb',
    ];

    public function capabilities(): DriverCapabilities
    {
        return new DriverCapabilities(full: true, inline: true);
    }

    public function render(RenderRequest $request): RenderResult
    {
        $type = str_replace('x-unknown', 'x-extension', $request->part->fullType());
        $language = self::LANGUAGES[$type] ?? 'plain';
        $html = '<pre class="brush: ' . $language . '">'
            . htmlspecialchars($request->part->bodyString(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</pre>';

        if ($request->mode === RenderMode::Full) {
            $html = '<html><body>' . $html . '</body></html>';
        }

        return RenderResult::forPart(new RenderedPart(
            $request->mimeId,
            $html,
            'text/html; charset=UTF-8',
        ));
    }
}
