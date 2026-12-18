<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Support;

use ValueError;

/**
 * The headers a user checks first, decoded, for the top of "show original": a subject with one accented letter or an
 * emoji is often sent as `=?utf-8?B?…?=`, which nobody can read in the raw source. The summary must never say more
 * than the source does, so a word that does not decode stays as it is, every occurrence of a header is listed, and
 * line breaks and direction marks a sender hid in an encoded word cannot fake an extra line.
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

    private const array NOT_TEXT = [
        '7bit',
        '8bit',
        'auto',
        'base64',
        'html',
        'html-entities',
        'pass',
        'qprint',
        'quoted-printable',
        'uuencode',
        'wchar',
    ];

    private const string WORD = '=\?([^?\s*]+)(?:\*[^?\s]*)?\?([BbQq])\?([^?\s]*)\?=';

    private const string ENCODED_WORD = '/(=\?[^?\s]+\?[BbQq]\?[^?\s]*\?=)/';

    /**
     * @return list<array{0: string, 1: string}> Header name and decoded value, ordered as NAMES, each occurrence once
     */
    public static function decoded(string $source): array
    {
        $found = array_fill_keys(self::NAMES, []);

        foreach (self::lines(self::head($source)) as $line) {
            if (preg_match('/^([A-Za-z0-9-]+):[ \t]*(.*)$/s', $line, $match) !== 1) {
                continue;
            }

            $name = self::name($match[1]);

            if (! is_null($name)) {
                $found[$name][] = self::decode(trim($match[2]));
            }
        }

        $headers = [];

        foreach ($found as $name => $values) {
            foreach ($values as $value) {
                $headers[] = [$name, $value];
            }
        }

        return $headers;
    }

    private static function head(string $source): string
    {
        $ends = array_filter([strpos($source, "\r\n\r\n"), strpos($source, "\n\n")], is_int(...));

        return $ends === [] ? $source : substr($source, 0, min($ends));
    }

    /**
     * @return list<string>
     */
    private static function lines(string $head): array
    {
        $unfolded = preg_replace('/\r?\n(?=[ \t])/', '', $head) ?? $head;

        return preg_split('/\r?\n/', $unfolded) ?: [];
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
        if (! mb_check_encoding($value, 'UTF-8')) {
            // An old mail program writes an accented letter unencoded in its own charset, mostly Windows-1252.
            $value = mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
        }

        $parts = preg_split(self::ENCODED_WORD, $value, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [$value];
        $decoded = '';
        $previousDecoded = false;
        $gap = '';

        foreach ($parts as $part) {
            $word = preg_match('/^'.self::WORD.'$/', $part, $match) === 1 ? self::word(...$match) : null;

            if (is_null($word) && $previousDecoded && trim($part) === '') {
                // Whitespace between two encoded words that both decode is not part of the text (RFC 2047, 6.2).
                $gap = $part;

                continue;
            }

            $decoded .= (is_null($word) || ! $previousDecoded ? $gap : '').($word ?? $part);
            $previousDecoded = ! is_null($word);
            $gap = '';
        }

        $decoded .= $gap;

        return self::printable($decoded);
    }

    /**
     * One encoded word, or null when it does not decode cleanly, so the caller keeps it as written.
     */
    private static function word(string $word, string $charset, string $encoding, string $text): ?string
    {
        if (! self::isTextCharset($charset)) {
            return null;
        }

        $bytes = strtoupper($encoding) === 'B'
            ? base64_decode($text, true)
            : quoted_printable_decode(str_replace('_', ' ', $text));

        if ($bytes === false) {
            return null;
        }

        try {
            if (! mb_check_encoding($bytes, $charset)) {
                return null;
            }

            $decoded = mb_convert_encoding($bytes, 'UTF-8', $charset);
        } catch (ValueError) {
            return null;
        }

        return mb_check_encoding($decoded, 'UTF-8') ? $decoded : null;
    }

    /**
     * A real text charset mbstring knows, by name or alias. Not `auto`, a list, or a transfer encoding such as `base64`
     * or `HTML-ENTITIES`, which mbstring also accepts but which return other bytes than text.
     */
    private static function isTextCharset(string $charset): bool
    {
        $charset = strtolower($charset);

        if (preg_match('/^[a-z0-9._:-]+$/', $charset) !== 1 || in_array($charset, self::NOT_TEXT, true)) {
            return false;
        }

        foreach (mb_list_encodings() as $encoding) {
            if (in_array(strtolower($encoding), self::NOT_TEXT, true)) {
                continue;
            }

            if (in_array($charset, array_map(strtolower(...), [$encoding, ...mb_encoding_aliases($encoding)]), true)) {
                return true;
            }
        }

        return false;
    }

    private static function printable(string $value): string
    {
        $value = mb_scrub($value, 'UTF-8');
        $value = preg_replace('/[\r\n\t]+/', ' ', $value) ?? '';

        // Control characters, line and paragraph separators and direction marks could fake a line or reverse its text.
        return preg_replace('/[\p{Cc}\p{Zl}\p{Zp}\p{Bidi_Control}\x{200B}\x{FEFF}]/u', "\u{FFFD}", $value) ?? '';
    }
}
