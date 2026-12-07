<?php

declare(strict_types=1);

namespace SynchoraHealth\Immunization;

use Carbon\Carbon;
use DomainException;
use Illuminate\Database\Connection;

final class Registry
{
    /** Schedule entries use code, age_days, prerequisite and interval_days. */
    public function __construct(private Connection $db, private array $schedule)
    {
    }

    public function register(string $clinic, string $name, string $birthDate): int
    {
        return $this->db->table('registry_children')->insertGetId([
            'clinic' => $clinic,
            'name' => $name,
            'birth_date' => $birthDate,
        ]);
    }

    public function record(string $clinic, int $childId, string $code, string $date, string $actor): ?int
    {
        return $this->db->transaction(function () use ($clinic, $childId, $code, $date, $actor) {
            $child = $this->child($clinic, $childId);
            if (!$child) {
                return null;
            }

            if (!in_array($code, array_column($this->schedule, 'code'), true)) {
                throw new DomainException('Unknown dose code.');
            }
            $this->validateDate($child->birth_date, $date);
            $created = $this->db->table('registry_doses')->insertOrIgnore([
                'child_id' => $childId,
                'code' => $code,
                'given_on' => $date,
                'recorded_by' => $actor,
                'revision' => 1,
            ]);
            if ($created !== 1) {
                throw new RevisionConflict('This dose already exists.');
            }

            return (int) $this->db->table('registry_doses')
                ->where('child_id', $childId)->where('code', $code)->value('id');
        });
    }

    public function correct(
        string $clinic,
        int $childId,
        int $doseId,
        int $revision,
        string $date,
        string $reason,
        string $actor
    ): ?int {
        return $this->db->transaction(function () use ($clinic, $childId, $doseId, $revision, $date, $reason, $actor) {
            $child = $this->child($clinic, $childId);
            if (!$child) {
                return null;
            }

            $dose = $this->db->table('registry_doses')->where('child_id', $childId)->where('id', $doseId);
            $previous = $dose->first();
            if (!$previous) {
                return null;
            }

            if ((int) $previous->revision !== $revision) {
                throw new RevisionConflict('The dose revision has changed.');
            }

            $this->validateDate($child->birth_date, $date);
            $updated = $dose->where('revision', $revision)->update([
                'given_on' => $date,
                'revision' => $revision + 1,
            ]);
            if ($updated !== 1) {
                throw new RevisionConflict('The dose revision has changed.');
            }

            $this->db->table('registry_dose_revisions')->insert([
                'dose_id' => $doseId,
                'revision' => $revision + 1,
                'previous_given_on' => $previous->given_on,
                'given_on' => $date,
                'reason' => $reason,
                'corrected_by' => $actor,
                'corrected_at' => Carbon::now('UTC')->toDateTimeString(),
            ]);

            return $revision + 1;
        });
    }

    public function nextDue(string $clinic, int $childId): ?array
    {
        $child = $this->child($clinic, $childId);
        if (!$child) {
            return null;
        }

        $given = $this->db->table('registry_doses')->where('child_id', $childId)->pluck('given_on', 'code');
        $birth = Carbon::parse($child->birth_date, 'UTC');
        $eligible = [];

        foreach ($this->schedule as $entry) {
            $code = $entry['code'];
            $prerequisite = $entry['prerequisite'];
            if ($given->has($code) || ($prerequisite !== null && !$given->has($prerequisite))) {
                continue;
            }

            $previous = $prerequisite === null ? null : Carbon::parse($given[$prerequisite], 'UTC');
            [$due] = DoseTiming::effectiveDueDate(
                $birth->copy()->addDays($entry['age_days']),
                $previous,
                $entry['interval_days']
            );
            $eligible[] = ['code' => $code, 'due_on' => $due->toDateString()];
        }

        return ['next_due' => NextDue::group($eligible, 'due_on')[0] ?? null];
    }

    private function child(string $clinic, int $childId): ?object
    {
        return $this->db->table('registry_children')->where('clinic', $clinic)->where('id', $childId)->first();
    }

    private function validateDate(string $birthDate, string $date): void
    {
        if ($date < $birthDate || $date > Carbon::today('UTC')->toDateString()) {
            throw new DomainException('Administration date must fall between birth and today.');
        }
    }
}
