<?php

namespace Database\Seeders;

use App\Enums\ExpenseCategory;
use App\Enums\FinancialEntryType;
use App\Enums\InventoryCategory;
use App\Enums\RevenueCategory;
use App\Models\FarmSetting;
use App\Models\FeedRecord;
use App\Models\FinancialTransaction;
use App\Models\PoultryBatch;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Database\Seeder;

class RealisticDemoSeeder extends Seeder
{
    private const FLAG = 'demo_dataset_v3_seeded';

    public function run(): void
    {
        if (FarmSetting::getValue(self::FLAG) === '1') {
            $this->command?->warn('Realistic demo dataset v3 already seeded.');

            return;
        }

        $manager = User::query()->where('email', 'manager@riamelfarm.com')->first();
        $secretary = User::query()->where('email', 'secretary@riamelfarm.com')->first();
        $flockman = User::query()->where('email', 'flockman@riamelfarm.com')->first();

        if (! $manager) {
            return;
        }

        User::query()->where('email', 'manager@riamelfarm.com')->update(['name' => 'Rosa Mendoza']);

        $batches = PoultryBatch::query()->orderBy('arrival_date')->get();

        $this->seedFinancialHistory($manager, $batches);
        $this->seedOperationalHistory($batches, $flockman ?? $manager, $secretary ?? $manager);

        FarmSetting::setValue(self::FLAG, '1');
        $this->command?->info('Realistic demo dataset v3 seeded.');
    }

    /**
     * @param  \Illuminate\Support\Collection<int, PoultryBatch>  $batches
     */
    private function seedFinancialHistory(User $recorder, $batches): void
    {
        $monthlyRevenue = [
            ['poultry' => 485000, 'manure' => 18500, 'other' => 3200],
            ['poultry' => 512000, 'manure' => 22000, 'other' => 4500],
            ['poultry' => 468000, 'manure' => 19800, 'other' => 2800],
            ['poultry' => 545000, 'manure' => 24500, 'other' => 5100],
            ['poultry' => 398000, 'manure' => 16200, 'other' => 3900],
        ];

        $monthlyExpenses = [
            ['feed' => 198000, 'medicine' => 28500, 'maintenance' => 12000, 'utilities' => 18500, 'labor' => 95000, 'other' => 8200],
            ['feed' => 215000, 'medicine' => 31200, 'maintenance' => 8500, 'utilities' => 19200, 'labor' => 95000, 'other' => 6800],
            ['feed' => 205500, 'medicine' => 26800, 'maintenance' => 14200, 'utilities' => 17800, 'labor' => 96000, 'other' => 7400],
            ['feed' => 228000, 'medicine' => 33500, 'maintenance' => 9800, 'utilities' => 20100, 'labor' => 97000, 'other' => 9100],
            ['feed' => 186000, 'medicine' => 24100, 'maintenance' => 11500, 'utilities' => 16900, 'labor' => 94000, 'other' => 6200],
        ];

        for ($m = 4; $m >= 0; $m--) {
            $monthDate = now()->subMonths($m)->startOfMonth()->addDays(4);
            $idx = 4 - $m;
            $batch = $batches->get($idx % max(1, $batches->count()));

            $entries = [
                [FinancialEntryType::Revenue, RevenueCategory::VitarichSales, $monthlyRevenue[$idx]['poultry'], 'Harvest delivery to Vitarich — weight-based payment'],
                [FinancialEntryType::Revenue, RevenueCategory::ManureSales, $monthlyRevenue[$idx]['manure'], 'Chicken manure sold to external buyer after house cleanup'],
                [FinancialEntryType::Revenue, RevenueCategory::OtherIncome, $monthlyRevenue[$idx]['other'], 'Miscellaneous farm income'],
                [FinancialEntryType::Expense, ExpenseCategory::Feed, $monthlyExpenses[$idx]['feed'], 'Monthly feed purchases'],
                [FinancialEntryType::Expense, ExpenseCategory::Medicine, $monthlyExpenses[$idx]['medicine'], 'Vaccines and supplements'],
                [FinancialEntryType::Expense, ExpenseCategory::Maintenance, $monthlyExpenses[$idx]['maintenance'], 'House repairs and equipment'],
                [FinancialEntryType::Expense, ExpenseCategory::Utilities, $monthlyExpenses[$idx]['utilities'], 'Electricity and water'],
                [FinancialEntryType::Expense, ExpenseCategory::Labor, $monthlyExpenses[$idx]['labor'], 'Flockmen and farm labor wages'],
                [FinancialEntryType::Expense, ExpenseCategory::Other, $monthlyExpenses[$idx]['other'], 'Transport and sundry costs'],
            ];

            foreach ($entries as [$type, $category, $amount, $description]) {
                FinancialTransaction::query()->firstOrCreate(
                    [
                        'entry_type' => $type->value,
                        'category' => $category->value,
                        'transaction_date' => $monthDate->toDateString(),
                        'description' => $description,
                    ],
                    [
                        'amount' => $amount,
                        'poultry_batch_id' => $type === FinancialEntryType::Revenue && $category === RevenueCategory::VitarichSales
                            ? $batch?->id
                            : null,
                        'buyer_name' => $category === RevenueCategory::ManureSales ? 'GreenGrow Fertilizers' : null,
                        'quantity' => $category === RevenueCategory::ManureSales ? 12 + $idx : null,
                        'unit_price' => $category === RevenueCategory::ManureSales ? round($amount / max(1, 12 + $idx), 2) : null,
                        'recorded_by' => $recorder->id,
                    ],
                );
            }
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, PoultryBatch>  $batches
     */
    private function seedOperationalHistory($batches, User $flockman, User $secretary): void
    {
        $growing = $batches->filter(fn (PoultryBatch $b) => $b->status->value === 'growing');

        foreach ($growing as $batchIndex => $batch) {
            for ($m = 4; $m >= 0; $m--) {
                $month = now()->subMonths($m);
                for ($day = 3; $day <= 25; $day += 7) {
                    $date = $month->copy()->day(min($day, $month->daysInMonth));
                    if ($date->lt($batch->arrival_date)) {
                        continue;
                    }

                    $recordedAt = $date->copy()->setTime(7, 30);

                    FeedRecord::query()->firstOrCreate(
                        [
                            'poultry_batch_id' => $batch->id,
                            'record_date' => $date->toDateString(),
                        ],
                        [
                            'inventory_item_id' => \App\Models\InventoryItem::query()->where('category', InventoryCategory::Feed)->value('id') ?? 1,
                            'quantity' => 22 + ($batchIndex * 2) + ($m * 0.5),
                            'remarks' => 'Weekly feed allocation',
                            'recorded_by' => $flockman->id,
                            'created_at' => $recordedAt,
                            'updated_at' => $recordedAt,
                        ],
                    );
                }
            }
        }

        for ($m = 4; $m >= 0; $m--) {
            $month = now()->subMonths($m);
            for ($v = 0; $v < 4 + ($m % 2); $v++) {
                $date = $month->copy()->day(5 + ($v * 6));
                $timeIn = $date->copy()->setTime(8 + $v, 15);

                Visitor::query()->firstOrCreate(
                    ['qr_code' => 'V-HIST-'.$month->format('Ym').'-'.str_pad((string) $v, 2, '0', STR_PAD_LEFT)],
                    [
                        'visitor_name' => ['Juan Reyes', 'FeedCorp Delivery', 'Dr. Santos', 'Maintenance Crew'][$v % 4],
                        'vehicle_info' => 'KI-'.(4100 + $m * 10 + $v),
                        'purpose' => ['Feed delivery', 'Veterinary check', 'Equipment repair', 'Buyer visit'][$v % 4],
                        'visit_date' => $date->toDateString(),
                        'time_in' => $timeIn->format('H:i:s'),
                        'time_out' => $timeIn->copy()->addHours(2)->format('H:i:s'),
                        'qr_expires_at' => $date->copy()->addDay(),
                        'qr_active' => false,
                        'sanitation_checklist' => ['foot_bath_completed' => true, 'hands_sanitized' => true],
                        'registered_by' => $secretary->id,
                        'created_at' => $timeIn,
                        'updated_at' => $timeIn->copy()->addHours(2),
                    ],
                );
            }
        }
    }
}
