<?php

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Models\Visitor;
use Database\Seeders\Support\DemoSignatureFactory;
use Illuminate\Database\Seeder;

class DemoVisitorsSeeder extends Seeder
{
    public function run(): void
    {
        $secretary = User::query()->where('email', 'secretary@riameldemo.test')->firstOrFail();
        $context = new DemoContext();
        $names = ['Liza Navarro', 'Ramon Lim', 'Grace Mercado', 'Paolo Fernandez', 'Mia Castillo', 'AgriSupply Driver'];
        $purposes = ['Feed delivery', 'Veterinary visit', 'Equipment maintenance', 'Farm inspection', 'Biosecurity review'];
        for ($i = 0; $i < 30; $i++) {
            $date = $context->now->copy()->subDays(238 - ($i * 8));
            $timeIn = $date->copy()->setTime(7 + ($i % 4), ($i * 7) % 50);
            $checkedIn = $i === 29;
            $qr = Visitor::nextQrCode();
            Visitor::query()->create([
                'visitor_name' => $names[$i % count($names)], 'vehicle_info' => $i % 3 === 0 ? null : 'KIA-'.(4100 + $i),
                'purpose' => $purposes[$i % count($purposes)], 'visit_date' => $date->toDateString(),
                'time_in' => $timeIn->format('H:i:s'), 'time_out' => $checkedIn ? null : $timeIn->copy()->addHours(1 + ($i % 3))->format('H:i:s'),
                'qr_code' => $qr, 'qr_expires_at' => $checkedIn ? $context->now->copy()->addDay() : $date->copy()->addDay(),
                'qr_active' => $checkedIn, 'sanitation_checklist' => ['foot_bath_completed' => true, 'hands_sanitized' => $i % 7 !== 0,
                    'protective_gear_worn' => true, 'vehicle_disinfected' => $i % 5 !== 0],
                'signature_path' => DemoSignatureFactory::store("visitor-{$i}"), 'registered_by' => $secretary->id,
                'created_at' => $timeIn, 'updated_at' => $checkedIn ? $timeIn : $timeIn->copy()->addHours(2),
            ]);
        }
    }
}
