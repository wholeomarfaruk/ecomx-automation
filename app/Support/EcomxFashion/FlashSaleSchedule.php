<?php

namespace App\Support\EcomxFashion;

use Illuminate\Support\Carbon;

/**
 * Resolves the flash-sale timing saved in the admin (home → flash-sale
 * section config) into the window the storefront countdown runs on. Shared by
 * the homepage band and the product page strip so both always agree.
 *
 * Modes:
 *   - 'repeat': the countdown restarts every `repeatHours`, counted from
 *     `startsAt` (or from midnight Dhaka time when no start is set).
 *   - 'once': runs until `endsAt`, then the flash sale UI disappears.
 *
 * Admin datetimes are entered in the site timezone.
 */
class FlashSaleSchedule
{
    /** Repeat anchor when no start time is set: a Dhaka midnight. */
    protected const DEFAULT_ANCHOR = '2026-01-01T00:00:00+06:00';

    /**
     * Current window of a flash sale section (the product page follows the
     * original one), or null when the sale hasn't started / is over.
     *
     * @return array{end: int, repeat: int}|null Unix millis; repeat is 0 for a one-time sale.
     */
    public static function current(string $sectionKey = 'flash-sale'): ?array
    {
        $config = PageSectionConfigRegistry::find('home', $sectionKey) ?? [];
        $now = now()->getTimestamp();
        $start = static::timestamp($config['startsAt'] ?? null);

        if ($start !== null && $now < $start) {
            return null;
        }

        if (($config['timerMode'] ?? 'repeat') === 'once') {
            $end = static::timestamp($config['endsAt'] ?? null);

            return $end !== null && $now < $end ? ['end' => $end * 1000, 'repeat' => 0] : null;
        }

        $period = max(1, (int) ($config['repeatHours'] ?? 24)) * 3600;
        $anchor = $start ?? Carbon::parse(static::DEFAULT_ANCHOR)->getTimestamp();
        $end = $anchor + (intdiv($now - $anchor, $period) + 1) * $period;

        return ['end' => $end * 1000, 'repeat' => $period * 1000];
    }

    protected static function timestamp(?string $value): ?int
    {
        return filled($value) ? Carbon::parse($value, site_timezone())->getTimestamp() : null;
    }
}
