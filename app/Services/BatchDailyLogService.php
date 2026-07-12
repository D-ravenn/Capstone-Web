<?php

namespace App\Services;

use App\Models\FeedRecord;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use Illuminate\Support\Carbon;

class BatchDailyLogService
{
    public function __construct(
        private readonly MedicationProgramService $medicationProgram,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forBatch(PoultryBatch $batch): array
    {
        $start = $batch->arrival_date->copy()->startOfDay();
        $end = ($batch->harvest_date ?? now())->copy()->startOfDay();

        if ($end->lt($start)) {
            $end = now()->startOfDay();
        }

        $feedByDate = FeedRecord::query()
            ->where('poultry_batch_id', $batch->id)
            ->get()
            ->groupBy(fn (FeedRecord $record) => $record->record_date->toDateString())
            ->map(fn ($records) => round($records->sum('quantity'), 2));

        $mortalityByDate = MortalityRecord::query()
            ->where('poultry_batch_id', $batch->id)
            ->get()
            ->groupBy(fn (MortalityRecord $record) => $record->record_date->toDateString())
            ->map(function ($records) {
                return [
                    'am' => (int) $records->sum(fn (MortalityRecord $r) => $r->deaths_am ?? 0),
                    'pm' => (int) $records->sum(fn (MortalityRecord $r) => $r->deaths_pm ?? 0),
                    'total' => (int) $records->sum('death_count'),
                ];
            });

        $rows = [];
        $cumulativeFeed = 0.0;
        $cumulativeMortality = 0;
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $dateKey = $cursor->toDateString();
            $dayNumber = $start->diffInDays($cursor) + 1;
            $feed = (float) ($feedByDate[$dateKey] ?? 0);
            $cumulativeFeed += $feed;

            $mortality = $mortalityByDate[$dateKey] ?? ['am' => 0, 'pm' => 0, 'total' => 0];
            $dailyDeaths = $mortality['total'];
            $cumulativeMortality += $dailyDeaths;

            $rows[] = [
                'date' => $dateKey,
                'date_label' => $cursor->format('m-d'),
                'day' => $dayNumber,
                'feed' => $feed > 0 ? $feed : null,
                'cumulative_feed' => $cumulativeFeed > 0 ? round($cumulativeFeed, 2) : null,
                'deaths_am' => $mortality['am'] > 0 ? $mortality['am'] : null,
                'deaths_pm' => $mortality['pm'] > 0 ? $mortality['pm'] : null,
                'deaths_daily' => $dailyDeaths > 0 ? $dailyDeaths : null,
                'cumulative_mortality' => $cumulativeMortality > 0 ? $cumulativeMortality : null,
                'is_today' => $cursor->isToday(),
            ];

            $cursor->addDay();
        }

        return [
            'batch' => $batch,
            'rows' => $rows,
            'totals' => [
                'feed' => round($feedByDate->sum(), 2),
                'mortality' => $cumulativeMortality,
            ],
            'today_schedule' => $this->medicationProgram->scheduleForBatch($batch),
        ];
    }
}
