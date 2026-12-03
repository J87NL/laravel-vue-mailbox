<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Support;

use DirectoryTree\ImapEngine\Attachment;

class AttachmentMedia
{
    public const IMAGE_TYPES = [
        'image/gif',
        'image/jpeg',
        'image/png',
        'image/svg+xml',
        'image/webp',
    ];

    public const PDF = 'application/pdf';

    public const SVG = 'image/svg+xml';

    public const SVG_POLICY = "default-src 'none'; style-src 'unsafe-inline'; sandbox";

    public const PDF_POLICY = "frame-ancestors 'self'";

    public static function type(string $contentType): string
    {
        return strtolower(trim(explode(';', $contentType)[0]));
    }

    public static function isImage(string $contentType): bool
    {
        return in_array(self::type($contentType), self::IMAGE_TYPES, true);
    }

    public static function isPreviewable(string $contentType): bool
    {
        return self::isImage($contentType) || self::type($contentType) === self::PDF;
    }

    public static function filename(Attachment $attachment): string
    {
        $filename = trim((string) preg_replace('/[\/\\\\\x00-\x1F\x7F]+/u', '-', (string) $attachment->filename()), ' .-');

        return $filename === '' ? 'attachment' : $filename;
    }
}
