<?php

namespace Database\Seeders\Demo;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Carbon;

class DemoContext
{
    public const FLAG = 'demo_dataset_v6_seeded';

    public readonly Carbon $now;

    public function __construct()
    {
        mt_srand(20260814);
        $this->now = now()->copy()->startOfDay();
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

    public static function manager(): User
    {
        return User::query()->where('email', 'manager@riameldemo.test')->first()
            ?? User::query()->where('role', UserRole::Manager)->orderBy('id')->firstOrFail();
    }

    public static function secretary(): User
    {
        return User::query()->where('email', 'secretary@riameldemo.test')->first()
            ?? User::query()->where('role', UserRole::Secretary)->orderBy('id')->firstOrFail();
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    public static function flockmen()
    {
        $demo = User::query()
            ->where('role', UserRole::Flockman)
            ->where('email', 'like', 'flockman%@riameldemo.test')
            ->orderBy('email')
            ->get();

        if ($demo->isNotEmpty()) {
            return $demo->values();
        }

        return User::query()
            ->where('role', UserRole::Flockman)
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->values();
    }
}
