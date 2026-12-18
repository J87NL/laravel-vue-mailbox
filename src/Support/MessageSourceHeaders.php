<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Support;

/**
 * The headers a user checks first, decoded, for the top of "show original": a subject with one accented letter or an
 * emoji is often sent as `=?utf-8?B?…?=`, which nobody can read in the raw source.
 */
class MessageSourceHeaders
{
    private const array NAMES = [
        'Subject',
        'From',
        'To',
        'Cc',
        'Date',
        'Message-ID',
    ];

    /**
     * @return array<string, string> Header name => decoded value, in the order of NAMES, for the headers present
     */
    public static function decoded(string $source): array
    {
        $head = preg_split('/\r?\n\r?\n/', $source, 2)[0] ?? '';
        $unfolded = (string) preg_replace('/\r?\n[ \t]+/', ' ', $head);
        $found = [];

        foreach (preg_split('/\r?\n/', $unfolded) ?: [] as $line) {
            if (preg_match('/^([A-Za-z0-9-]+):[ \t]*(.*)$/', $line, $match) !== 1) {
                continue;
            }

            $name = self::name($match[1]);

            if (! is_null($name) && ! array_key_exists($name, $found)) {
                $found[$name] = self::decode(trim($match[2]));
            }
        }

        return array_filter(array_map(fn (string $name): ?string => $found[$name] ?? null, array_combine(self::NAMES, self::NAMES)), 'is_string');
    }

    private static function name(string $header): ?string
    {
        foreach (self::NAMES as $name) {
            if (strcasecmp($name, $header) === 0) {
                return $name;
            }
        }

        return null;
    }

    private static function decode(string $value): string
    {
        $decoded = @iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');

        return $decoded === false ? $value : $decoded;
    }
}
