<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use J87NL\VueMailbox\Support\ShortDate;

beforeEach(function (): void {
    config()->set('mailbox.display_timezone', 'Europe/Amsterdam');
    $this->travelTo(CarbonImmutable::parse('2026-11-30 18:00', 'Europe/Amsterdam'));
});

it('formats a date the way a mail app does', function (string $locale, string $sentAt, string $expected): void {
    app()->setLocale($locale);

    expect(ShortDate::format(CarbonImmutable::parse($sentAt, 'Europe/Amsterdam')))->toBe($expected);
})->with([
    'today' => ['nl', '2026-11-30 00:05', '00:05'],
    'yesterday' => ['nl', '2026-11-29 23:59', 'zo'],
    'six days ago' => ['nl', '2026-11-24 08:00', 'di'],
    'a week ago' => ['nl', '2026-11-23 23:59', '23 nov'],
    'earlier this year' => ['nl', '2026-01-02 10:00', '2 jan'],
    'last year' => ['nl', '2025-11-24 10:00', '24-11-2025'],
    'weekday in English' => ['en', '2026-11-29 12:00', 'Su'],
    'month in English' => ['en', '2026-03-05 12:00', '5 Mar'],
    'later today by a sender clock ahead' => ['nl', '2026-11-30 21:00', '21:00'],
    'tomorrow by a sender clock ahead' => ['nl', '2026-12-01 09:00', '1 dec'],
]);

it('shows the weekday across the turn of the year', function (): void {
    app()->setLocale('nl');
    $this->travelTo(CarbonImmutable::parse('2027-01-02 10:00', 'Europe/Amsterdam'));

    expect(ShortDate::format(CarbonImmutable::parse('2026-12-28 10:00', 'Europe/Amsterdam')))->toBe('ma')
        ->and(ShortDate::format(CarbonImmutable::parse('2026-12-26 10:00', 'Europe/Amsterdam')))->toBe('26-12-2026');
});

it('counts days in the display timezone around a daylight saving change', function (): void {
    app()->setLocale('nl');
    $this->travelTo(CarbonImmutable::parse('2026-10-31 12:00', 'Europe/Amsterdam'));

    expect(ShortDate::format(CarbonImmutable::parse('2026-10-25 01:30', 'Europe/Amsterdam')))->toBe('zo')
        ->and(ShortDate::format(CarbonImmutable::parse('2026-10-24 21:30', 'UTC')))->toBe('24 okt');
});

it('uses the display timezone to decide what today is', function (): void {
    app()->setLocale('nl');

    expect(ShortDate::format(CarbonImmutable::parse('2026-11-29 23:30', 'UTC')))->toBe('00:30');
});

it('shows nothing without a date', function (): void {
    expect(ShortDate::format(null))->toBe('');
});
