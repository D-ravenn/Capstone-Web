<?php

namespace Database\Seeders\Demo;

use Illuminate\Support\Carbon;

class DemoContext
{
    public const FLAG = 'demo_dataset_v4_seeded';

    public readonly Carbon $now;

    public readonly Carbon $historyStart;

    public function __construct()
    {
        mt_srand(20260715);
        $this->now = now()->copy()->startOfDay();
        $this->historyStart = $this->now->copy()->subMonths(8);
    }

    public function int(int $min, int $max): int
    {
        return mt_rand($min, $max);
    }

    public function pick(array $items): mixed
    {
        return $items[$this->int(0, count($items) - 1)];
    }

    public function dates(Carbon $from, Carbon $to, int $stepDays): \Generator
    {
        for ($date = $from->copy(); $date->lte($to); $date->addDays($stepDays)) {
            yield $date->copy();
        }
    }
}
