<?php

declare(strict_types=1);

use J87NL\VueMailbox\Support\MessageSourceHeaders;

it('decodes the main headers in a fixed order, whatever their case, folding or line endings', function (string $eol): void {
    $source = implode($eol, [
        'message-id: <1@example.org>',
        'subject: =?utf-8?B?QWZzcHJhYWsgdsOzw7NyIDEyLTEy?=',
        "\t=?utf-8?Q?_(Trefpunt)?=",
        'CC: =?iso-8859-1?Q?Caf=E9?= <cafe@example.org>',
        'From: =?windows-1252?Q?=80uro?= <euro@example.org>',
        'Date: Fri, 18 Dec 2026 10:00:00 +0100',
        'X-Mailer: Something',
        '',
        'Subject: a body line that looks like a header',
    ]);

    expect(MessageSourceHeaders::decoded($source))->toBe([
        ['Subject', 'Afspraak vóór 12-12 (Trefpunt)'],
        ['From', '€uro <euro@example.org>'],
        ['Cc', 'Café <cafe@example.org>'],
        ['Date', 'Fri, 18 Dec 2026 10:00:00 +0100'],
        ['Message-ID', '<1@example.org>'],
    ]);
})->with([
    'crlf' => ["\r\n"],
    'lf' => ["\n"],
]);

it('cannot fake an extra summary line through a line break or direction mark inside an encoded word', function (): void {
    $hidden = base64_encode("Invoice\r\nFrom: ceo@bank.example\0\u{202E}");

    expect(MessageSourceHeaders::decoded("Subject: =?utf-8?B?{$hidden}?=\r\nFrom: real@example.org"))->toBe([
        ['Subject', "Invoice From: ceo@bank.example\u{FFFD}\u{FFFD}"],
        ['From', 'real@example.org'],
    ]);
});

it('keeps an encoded word that does not decode instead of dropping it', function (): void {
    $notUtf8 = base64_encode("caf\xE9");

    expect(MessageSourceHeaders::decoded("Subject: =?utf-8?B?!!!?= x =?utf-8?Q?ok?= =?x-unknown?Q?abc?= =?utf-8?B?{$notUtf8}?=\r\n"))->toBe([
        ['Subject', "=?utf-8?B?!!!?= x ok =?x-unknown?Q?abc?= =?utf-8?B?{$notUtf8}?="],
    ]);
});

it('reads an unencoded latin-1 header as Windows-1252 instead of dropping the letter', function (): void {
    expect(MessageSourceHeaders::decoded("Subject: caf\xE9 latin\r\n\r\nBody"))->toBe([
        ['Subject', 'café latin'],
    ]);
});

it('lists every occurrence of a header, so a second From shows up', function (): void {
    expect(MessageSourceHeaders::decoded("From: a@example.org\r\nFrom: b@example.org\r\n\r\n"))->toBe([
        ['From', 'a@example.org'],
        ['From', 'b@example.org'],
    ]);
});

it('returns nothing for a source without the main headers', function (): void {
    expect(MessageSourceHeaders::decoded("X-Only: this\r\n\r\nBody"))->toBe([])
        ->and(MessageSourceHeaders::decoded(''))->toBe([]);
});

it('keeps words in a charset that is not text, such as a transfer encoding, auto or a list, as written', function (string $charset): void {
    $hidden = base64_encode(base64_encode("pay\u{202E}fdp.exe\0\xFF"));
    $source = "Subject: =?{$charset}?B?{$hidden}?=\r\n";

    expect(MessageSourceHeaders::decoded($source))->toBe([
        ['Subject', "=?{$charset}?B?{$hidden}?="],
    ]);
})->with(['base64', 'Quoted-Printable', 'HTML-ENTITIES', 'uuencode', 'auto', 'utf-8,iso-8859-1', '8bit']);

it('replaces line separators and every direction control in a decoded word', function (): void {
    $hidden = base64_encode("a\u{2028}b\u{2029}c\u{061C}d\u{200B}e");

    expect(MessageSourceHeaders::decoded("Subject: =?utf-8?B?{$hidden}?="))->toBe([
        ['Subject', "a\u{FFFD}b\u{FFFD}c\u{FFFD}d\u{FFFD}e"],
    ]);
});

it('keeps the whitespace before a word that does not decode and decodes RFC 2231 and uppercase charsets', function (): void {
    expect(MessageSourceHeaders::decoded('Subject: =?utf-8?Q?a?= =?utf-8?B?!!!?= =?UTF-8*nl?q?b?= =?ISO-8859-1?Q?=E9?='))->toBe([
        ['Subject', 'a =?utf-8?B?!!!?= bé'],
    ]);
});
