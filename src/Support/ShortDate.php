<?php

declare(strict_types=1);

namespace J87NL\VueMailbox\Support;

use Carbon\CarbonInterface;
use J87NL\Mailbox\Support\DisplayTime;

final class ShortDate
{
    private const int WEEKDAY_DAYS = 6;

    public static function format(?CarbonInterface $date): string
    {
        if (is_null($date)) {
            return '';
        }

        $local = DisplayTime::local($date)->locale(app()->getLocale());
        $today = now(DisplayTime::timezone())->startOfDay();

        if ($local->isSameDay($today)) {
            return $local->format('H:i');
        }

        if ($local->lessThan($today) && $local->greaterThanOrEqualTo($today->copy()->subDays(self::WEEKDAY_DAYS))) {
            return rtrim($local->isoFormat('dd'), '.');
        }

        if ($local->year === $today->year) {
            return rtrim($local->isoFormat('D MMM'), '.');
        }

        return $local->format('d-m-Y');
    }
}
