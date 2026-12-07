<?php

namespace SynchoraHealth\Immunization;

use Carbon\Carbon;

final class DoseTiming
{
    /** @return array{0: Carbon, 1: bool, 2: ?Carbon} */
    public static function effectiveDueDate(Carbon $ageDueDate, ?Carbon $previousDose, ?int $minimumDays): array
    {
        if (!$previousDose || !$minimumDays) {
            return [$ageDueDate->copy(), false, null];
        }

        $earliest = $previousDose->copy()->startOfDay()->addDays($minimumDays);

        return $earliest->gt($ageDueDate)
            ? [$earliest->copy(), true, $earliest]
            : [$ageDueDate->copy(), false, $earliest];
    }
}
