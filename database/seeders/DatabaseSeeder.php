<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\Specialist;
use App\Support\Schedule;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    private const SERVICES = [
        'haircut' => 50,
        'hairstyling' => 70,
        'manicure' => 25,
    ];

    private const SPECIALISTS = [
        'A' => ['haircut', 'hairstyling'],
        'B' => ['haircut', 'manicure'],
        'C' => ['hairstyling', 'manicure'],
    ];

    public function run(): void
    {
        $services = [];
        foreach (self::SERVICES as $name => $duration) {
            $services[$name] = Service::firstOrCreate(
                ['name' => ucfirst($name)],
                ['duration_minutes' => $duration]
            );
        }

        $open = Schedule::date(now());
        $step = Schedule::stepMinutes();

        foreach (self::SPECIALISTS as $name => $provided) {
            $specialist = Specialist::firstOrCreate(['name' => "Specialist {$name}"]);
            $specialist->services()->syncWithoutDetaching(
                array_map(fn (string $key) => $services[$key]->id, $provided)
            );

            $service = $services[$provided[0]];

            foreach ([0, 4, 8] as $slot) {
                $start = $open->copy()->addMinutes($step * $slot);
                Appointment::create([
                    'specialist_id' => $specialist->id,
                    'service_id' => $service->id,
                    'start_at' => $start,
                    'end_at' => $start->copy()->addMinutes($service->duration_minutes),
                    'canceled' => false,
                ]);
            }
        }
    }
}
