<?php



namespace Database\Seeders;



use App\Models\FarmSetting;

use App\Models\PoultryBatch;

use App\Models\User;

use App\Models\WeightRecord;

use App\Services\WeightPricingService;

use Illuminate\Database\Seeder;

use Illuminate\Support\Carbon;



class WeightDemoSeeder extends Seeder

{

    private const FLAG = 'demo_weight_v1_seeded';



    public function run(): void

    {

        if (FarmSetting::getValue(self::FLAG) === '1') {

            return;

        }



        app(WeightPricingService::class)->ensureDefaults();



        $flockman = User::query()->where('email', 'flockman@riamelfarm.com')->first();

        if (! $flockman) {

            return;

        }



        $pricing = app(WeightPricingService::class);



        PoultryBatch::query()->each(function (PoultryBatch $batch) use ($flockman, $pricing) {

            $batch->update(['supplier_company' => 'Vitarich']);



            $endDate = Carbon::parse($batch->harvest_date ?? now());

            $cursor = Carbon::parse($batch->arrival_date)->copy()->addWeek();

            $week = 0;

            $baseWeight = 0.42 + ($batch->id % 3) * 0.04;



            while ($cursor->lte($endDate)) {

                $avg = round($baseWeight + ($week * 0.28), 3);



                WeightRecord::query()->create(

                    [

                        'poultry_batch_id' => $batch->id,

                        'record_date' => $cursor->toDateString(),

                        'avg_weight_kg' => $avg,

                        'birds_weighed' => min(50, max(20, (int) ($batch->current_population / 500))),

                        'estimated_total_kg' => round($avg * max(1, $batch->current_population), 2),

                        'weight_category' => $pricing->categoryLabel($avg),

                        'recorded_by' => $flockman->id,

                    ],

                );



                $cursor->addWeek();

                $week++;

            }

        });



        FarmSetting::setValue(self::FLAG, '1');

    }

}


