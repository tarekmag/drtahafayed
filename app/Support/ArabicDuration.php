<?php

namespace App\Support;

use Carbon\CarbonInterface;

final class ArabicDuration
{
    public static function waitedSince(?CarbonInterface $from): ?string
    {
        if ($from === null) {
            return null;
        }

        $minutes = (int) abs($from->diffInMinutes(now()));

        if ($minutes < 1) {
            return 'بقاله أقل من دقيقة';
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;
        $parts = [];

        if ($hours > 0) {
            $parts[] = self::hours($hours);
        }

        if ($rest > 0) {
            $parts[] = self::minutes($rest);
        }

        return 'بقاله '.implode(' و ', $parts);
    }

    private static function minutes(int $count): string
    {
        return match (true) {
            $count === 1 => 'دقيقة',
            $count === 2 => 'دقيقتين',
            $count <= 10 => $count.' دقائق',
            default => $count.' دقيقة',
        };
    }

    private static function hours(int $count): string
    {
        return match (true) {
            $count === 1 => 'ساعة',
            $count === 2 => 'ساعتين',
            $count <= 10 => $count.' ساعات',
            default => $count.' ساعة',
        };
    }
}
