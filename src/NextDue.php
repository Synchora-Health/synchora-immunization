<?php

declare(strict_types=1);

namespace SynchoraHealth\Immunization;

final class NextDue
{
    /**
     * Select all eligible doses on the earliest due date, preserving input order.
     *
     * @template T of array
     * @param iterable<T> $eligible
     * @return list<T>
     */
    public static function group(iterable $eligible, string $dateKey): array
    {
        $earliestDate = null;
        $group = [];

        foreach ($eligible as $dose) {
            $dueDate = $dose[$dateKey];
            if ($earliestDate === null || $dueDate < $earliestDate) {
                $earliestDate = $dueDate;
                $group = [];
            }
            if ($dueDate === $earliestDate) {
                $group[] = $dose;
            }
        }

        return $group;
    }
}
