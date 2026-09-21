<?php

namespace Database\Seeders\Demo;

use App\Models\Visitor;
use Database\Seeders\Support\DemoSignatureFactory;
use Illuminate\Database\Seeder;

class DemoVisitorsSeeder extends Seeder
{
    public function run(): void
    {
        $secretary = DemoContext::secretary();
        $context = new DemoContext();
        $people = [
            ['Liza Navarro', 'Feed delivery', 'KIA-4102'],
            ['Ramon Lim', 'Vitarich field visit', 'TOY-2281'],
            ['Grace Mercado', 'Equipment maintenance', 'FOT-8810'],
            ['Paolo Fernandez', 'Farm inspection', null],
            ['Mia Castillo', 'Biosecurity review', 'HYU-3304'],
            ['AgriSupply Driver', 'Supply delivery', 'ISU-1944'],
            ['Carlo Villanueva', 'Curtain repair quote', 'MIT-6720'],
            ['Ana Robles', 'Manure pickup', 'ELC-5591'],
        ];

        foreach ($people as $i => [$name, $purpose, $vehicle]) {
            $checkedIn = $i === 7;
            $date = $checkedIn ? $context->now : $context->now->copy()->subDays(1 + $i);
            $timeIn = $date->copy()->setTime(8 + ($i % 3), 10 + ($i * 4));
            $qr = Visitor::nextQrCode();
            Visitor::query()->create([
                'visitor_name' => $name,
                'vehicle_info' => $vehicle,
                'purpose' => $purpose,
                'visit_date' => $date->toDateString(),
                'time_in' => $timeIn->format('H:i:s'),
                'time_out' => $checkedIn ? null : $timeIn->copy()->addHours(1 + ($i % 2))->format('H:i:s'),
                'qr_code' => $qr,
                'qr_expires_at' => $checkedIn ? $context->now->copy()->addDay() : $date->copy()->addDay(),
                'qr_active' => $checkedIn,
                'sanitation_checklist' => [
                    'foot_bath_completed' => true,
                    'hands_sanitized' => true,
                    'protective_gear_worn' => true,
                    'vehicle_disinfected' => $vehicle !== null,
                ],
                'signature_path' => DemoSignatureFactory::store('visitor-'.$i),
                'registered_by' => $secretary->id,
                'created_at' => $timeIn,
                'updated_at' => $checkedIn ? $timeIn : $timeIn->copy()->addHours(2),
            ]);
        }
    }
}
