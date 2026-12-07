<?php

declare(strict_types=1);

/**
 * Copyright 2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.gnu.org/licenses/lgpl21.
 */

namespace Horde\Mime\Viewer\Registry;

use Horde\Mime\Viewer\Exception\ViewerException;

final readonly class MimeTypePattern
{
    public string $value;
    public bool $isWildcard;

    public function __construct(string $value)
    {
        $value = strtolower(trim($value));
        $token = '[a-z0-9!#$%&\x27+.^_`|~-]+';
        if (!preg_match(
            '/\A(?:' . $token . '|\*)\/(?:' . $token . '|\*)\z/',
            $value,
        )) {
            throw new ViewerException('Invalid MIME type pattern: ' . $value);
        }

        if (str_starts_with($value, '*/') && $value !== '*/*') {
            throw new ViewerException('Only a complete wildcard MIME type may use a wildcard primary type.');
        }

        $this->value = $value;
        $this->isWildcard = str_contains($value, '*');
    }

    public function matches(string $mediaType): bool
    {
        $mediaType = strtolower(trim($mediaType));
        $token = '[a-z0-9!#$%&\x27+.^_`|~-]+';
        if (!preg_match('/\A' . $token . '\/' . $token . '\z/', $mediaType)) {
            throw new ViewerException('Invalid MIME type: ' . $mediaType);
        }

        if ($this->value === '*/*') {
            return true;
        }

        if ($this->isWildcard) {
            return str_starts_with($mediaType, substr($this->value, 0, -1));
        }

        return $this->value === $mediaType;
    }

    public function specificity(): int
    {
        return $this->isWildcard ? 0 : 1;
    }
}
