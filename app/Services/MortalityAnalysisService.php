<?php

namespace App\Services;

use App\Enums\NotificationType;
use App\Models\FarmObservation;
use App\Models\MortalityAnalysis;
use App\Models\MortalityRecord;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * AI-assisted mortality analysis (paper-aligned).
 *
 * Uses historical mortality records and environmental observations
 * to generate advisory trends and risk indicators.
 * Does NOT perform computer vision or disease diagnosis from images.
 */
class MortalityAnalysisService
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function analyze(MortalityRecord $record, User $analyzer): MortalityAnalysis
    {
        if ($record->analysis()->exists()) {
            throw ValidationException::withMessages([
                'mortality_record_id' => ['This mortality record already has an analysis.'],
            ]);
        }

        $record->loadMissing('batch');
        $batchId = $record->poultry_batch_id;
        $asOf = $record->record_date instanceof Carbon
            ? $record->record_date->copy()
            : Carbon::parse($record->record_date);

        $history = MortalityRecord::query()
            ->where('poultry_batch_id', $batchId)
            ->whereDate('record_date', '<=', $asOf)
            ->orderBy('record_date')
            ->get(['id', 'death_count', 'cause', 'record_date']);

        $observations = FarmObservation::query()
            ->where('poultry_batch_id', $batchId)
            ->whereDate('record_date', '<=', $asOf)
            ->whereDate('record_date', '>=', $asOf->copy()->subDays(7))
            ->orderByDesc('record_date')
            ->get(['id', 'temperature', 'humidity', 'environmental_conditions', 'observation', 'record_date']);

        $result = $this->buildAnalysis($record, $history, $observations);

        $analysis = MortalityAnalysis::create([
            'mortality_record_id' => $record->id,
            'mortality_record_image_id' => $record->images()->value('id'),
            'analysis_summary' => $result['summary'],
            'recommendations' => $result['recommendations'],
            'confidence_score' => $result['confidence'],
            'risk_level' => $result['risk_level'],
            'trend_indicator' => $result['trend_indicator'],
            'metrics' => $result['metrics'],
            'disclaimer' => MortalityAnalysis::DISCLAIMER,
            'analyzed_by' => $analyzer->id,
        ]);

        if (in_array($result['risk_level'], ['high', 'critical'], true)) {
            $this->notifications->notifyManagersAndSecretaries(
                NotificationType::MortalityAlert,
                'Unusual mortality pattern detected',
                sprintf(
                    'Batch %s shows a %s mortality risk (%s). Review advisory AI analysis for decision support.',
                    $record->batch?->batch_code ?? '#'.$batchId,
                    strtoupper($result['risk_level']),
                    $result['trend_indicator'],
                ),
                \App\Enums\NotificationPriority::Critical,
                $record->batch?->poultry_house_id,
                $batchId,
                [
                    'mortality_record_id' => $record->id,
                    'poultry_batch_id' => $batchId,
                    'risk_level' => $result['risk_level'],
                    'analysis_id' => $analysis->id,
                ],
                'ai-risk-'.$analysis->id,
            );
        }

        return $analysis;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, MortalityRecord>  $history
     * @param  \Illuminate\Support\Collection<int, FarmObservation>  $observations
     * @return array{
     *     summary: string,
     *     recommendations: string,
     *     confidence: int,
     *     risk_level: string,
     *     trend_indicator: string,
     *     metrics: array<string, mixed>
     * }
     */
    private function buildAnalysis(MortalityRecord $record, $history, $observations): array
    {
        $totalDeaths = (int) $history->sum('death_count');
        $daysCovered = max(1, $history->pluck('record_date')->unique()->count());
        $avgDaily = round($totalDeaths / $daysCovered, 2);
        $todayCount = (int) $record->death_count;

        $recent3 = $history->sortByDesc(fn ($r) => $r->record_date->toDateString())->take(3);
        $recentAvg = $recent3->avg('death_count') ?? 0;
        $prior = $history->slice(0, max(0, $history->count() - 3));
        $priorAvg = $prior->count() > 0 ? ($prior->avg('death_count') ?? 0) : $avgDaily;

        $trendRatio = $priorAvg > 0 ? ($recentAvg / $priorAvg) : ($recentAvg > 0 ? 2 : 1);
        $spike = $todayCount >= max(5, $avgDaily * 2);

        $temps = $observations->pluck('temperature')->filter(fn ($v) => $v !== null);
        $hums = $observations->pluck('humidity')->filter(fn ($v) => $v !== null);
        $avgTemp = $temps->count() ? round((float) $temps->avg(), 1) : null;
        $avgHumidity = $hums->count() ? round((float) $hums->avg(), 1) : null;

        $envFlags = [];
        if ($avgTemp !== null && ($avgTemp >= 34 || $avgTemp <= 18)) {
            $envFlags[] = 'temperature outside preferred broiler range';
        }
        if ($avgHumidity !== null && ($avgHumidity >= 80 || $avgHumidity <= 40)) {
            $envFlags[] = 'humidity outside preferred range';
        }

        if ($spike && $trendRatio >= 1.75) {
            $risk = 'critical';
            $trend = 'sharp_increase';
            $confidence = 86;
        } elseif ($spike || $trendRatio >= 1.4) {
            $risk = 'high';
            $trend = 'increasing';
            $confidence = 80;
        } elseif ($trendRatio >= 1.15) {
            $risk = 'moderate';
            $trend = 'slight_increase';
            $confidence = 72;
        } elseif ($trendRatio <= 0.85) {
            $risk = 'low';
            $trend = 'decreasing';
            $confidence = 70;
        } else {
            $risk = 'low';
            $trend = 'stable';
            $confidence = 68;
        }

        if ($envFlags !== [] && $risk === 'low') {
            $risk = 'moderate';
            $confidence = min(90, $confidence + 5);
        } elseif ($envFlags !== [] && in_array($risk, ['moderate', 'high'], true)) {
            $confidence = min(92, $confidence + 4);
        }

        $summary = sprintf(
            'Advisory analysis of historical mortality for batch %s shows a %s trend. '.
            'Current record: %d death(s) on %s. Average daily mortality across %d recorded day(s): %.2f. '.
            'Recent 3-record average: %.2f vs earlier average %.2f.',
            $record->batch?->batch_code ?? '#'.$record->poultry_batch_id,
            str_replace('_', ' ', $trend),
            $todayCount,
            $record->record_date->toDateString(),
            $daysCovered,
            $avgDaily,
            round((float) $recentAvg, 2),
            round((float) $priorAvg, 2),
        );

        if ($avgTemp !== null || $avgHumidity !== null) {
            $summary .= sprintf(
                ' Recent environmental observations (last 7 days): temperature %s°C, humidity %s%%.',
                $avgTemp !== null ? (string) $avgTemp : 'n/a',
                $avgHumidity !== null ? (string) $avgHumidity : 'n/a',
            );
        } else {
            $summary .= ' Limited structured temperature/humidity observations were available for the recent period.';
        }

        if ($envFlags !== []) {
            $summary .= ' Environmental flags: '.implode('; ', $envFlags).'.';
        }

        $summary .= ' This result is decision-support only and does not diagnose disease.';

        $recommendations = "1. Review recent mortality history and compare with feed and medicine records.\n".
            "2. Verify poultry house temperature, humidity, ventilation, and water availability.\n".
            "3. Increase monitoring frequency if the trend is increasing or risk is high/critical.\n".
            "4. Consult a veterinarian for clinical assessment if mortality remains elevated.\n".
            '5. Final operational decisions remain with farm personnel; AI output is advisory only.';

        return [
            'summary' => $summary,
            'recommendations' => $recommendations,
            'confidence' => $confidence,
            'risk_level' => $risk,
            'trend_indicator' => $trend,
            'metrics' => [
                'total_deaths_to_date' => $totalDeaths,
                'days_covered' => $daysCovered,
                'average_daily_mortality' => $avgDaily,
                'current_death_count' => $todayCount,
                'recent_average' => round((float) $recentAvg, 2),
                'prior_average' => round((float) $priorAvg, 2),
                'trend_ratio' => round((float) $trendRatio, 2),
                'average_temperature' => $avgTemp,
                'average_humidity' => $avgHumidity,
                'environmental_flags' => $envFlags,
                'observation_count' => $observations->count(),
            ],
        ];
    }
}
