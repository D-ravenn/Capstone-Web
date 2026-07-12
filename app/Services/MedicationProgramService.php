<?php

namespace App\Services;

use App\Models\PoultryBatch;

class MedicationProgramService
{
    /**
     * @return array<string, mixed>|null
     */
    public function scheduleForBatch(PoultryBatch $batch, ?int $ageDay = null): ?array
    {
        $ageDay ??= $batch->ageInDays();
        $maxDays = (int) config('medication_program.cycle_days', 35);

        if ($ageDay < 0 || $ageDay > $maxDays) {
            return null;
        }

        $population = max(1, (int) $batch->bird_count);
        $day = $this->dayDefinition($ageDay);
        $scale = $population / max(1, (int) config('medication_program.reference_population_per_house', 40800));

        $slots = [];
        foreach (config('medication_program.time_slots', []) as $key => $meta) {
            $slot = $day['slots'][$key] ?? null;
            if ($slot === null) {
                continue;
            }

            $waterLiters = isset($slot['water_liters'])
                ? (int) round($slot['water_liters'] * $scale)
                : null;
            $doseMll = (float) ($slot['dose_mll'] ?? 0);
            $totalMl = ($waterLiters !== null && $doseMll > 0)
                ? round($doseMll * $waterLiters, 1)
                : null;

            $slots[$key] = [
                'label' => $meta['label'],
                'window' => $meta['window'],
                'substance' => $slot['substance'],
                'dose_mll' => $doseMll,
                'water_liters' => $waterLiters,
                'total_ml' => $totalMl,
            ];
        }

        return [
            'program_name' => config('medication_program.name'),
            'age_day' => $ageDay,
            'batch_code' => $batch->batch_code,
            'population' => $population,
            'grams_per_bird' => $day['grams_per_bird'] ?? null,
            'bags_per_day' => $day['bags_per_day'] ?? null,
            'vaccination' => $day['vaccination'] ?? null,
            'notes' => config('medication_program.notes'),
            'slots' => $slots,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dayDefinition(int $ageDay): array
    {
        $days = config('medication_program.days', []);
        if (isset($days[$ageDay])) {
            return $days[$ageDay];
        }

        if ($ageDay >= 6) {
            $template = config('medication_program.chlorine_day_template', []);
            $grams = 16 + ($ageDay * 5);
            $bags = round(($grams * config('medication_program.reference_population_per_house', 40800)) / 1000 / 40, 1);

            return array_merge($template, [
                'grams_per_bird' => $grams,
                'bags_per_day' => $bags,
            ]);
        }

        return config('medication_program.days.0', []);
    }
}
