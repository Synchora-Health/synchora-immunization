<?php

namespace Tests;

use SynchoraHealth\Immunization\DoseTiming;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

final class ImmunizationDoseTimingTest extends TestCase
{
    public function test_due_date_respects_the_later_of_age_and_minimum_interval(): void
    {
        $ageDue = Carbon::parse('2026-01-20', 'UTC');
        $previous = Carbon::parse('2026-01-15 16:30:00', 'UTC');

        [$due, $shifted, $earliest] = DoseTiming::effectiveDueDate($ageDue, $previous, 14);
        self::assertSame('2026-01-29 00:00:00', $due->toDateTimeString());
        self::assertTrue($shifted);
        self::assertTrue($due->equalTo($earliest));
        self::assertSame('2026-01-15 16:30:00', $previous->toDateTimeString());

        [$due, $shifted, $earliest] = DoseTiming::effectiveDueDate($ageDue, $previous, 2);
        self::assertTrue($due->equalTo($ageDue));
        self::assertFalse($shifted);
        self::assertSame('2026-01-17', $earliest->toDateString());
    }

    public function test_unknown_previous_dose_leaves_age_based_date_unchanged(): void
    {
        $ageDue = Carbon::parse('2026-01-20', 'UTC');
        [$due, $shifted, $earliest] = DoseTiming::effectiveDueDate($ageDue, null, 14);

        self::assertTrue($due->equalTo($ageDue));
        self::assertFalse($shifted);
        self::assertNull($earliest);
    }
}
