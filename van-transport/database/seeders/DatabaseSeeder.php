<?php

namespace Database\Seeders;

use App\Models\Stop;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. System owner (super admin) account from .env
        $superAdminEmail = env('SUPER_ADMIN_EMAIL');
        $superAdminPassword = env('SUPER_ADMIN_PASSWORD');

        if (empty($superAdminEmail) || empty($superAdminPassword)) {
            throw new RuntimeException('SUPER_ADMIN_EMAIL and SUPER_ADMIN_PASSWORD must be configured in .env before running seeds.');
        }

        User::updateOrCreate(
            ['email' => strtolower($superAdminEmail)],
            [
                'name' => 'System Owner',
                'password' => Hash::make($superAdminPassword),
                'role' => 'super_admin',
                'terminal_id' => null,
                'is_active' => true,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        // 2. Sample Stops around Lopez, Quezon
        // Clearly labelled as sample placeholder data
        $stopsData = [
            [
                'name' => '[Sample] PUP Lopez Campus Terminal',
                'description' => '[Sample Data] Student pickup and boarding hub fronting Polytechnic University of the Philippines Lopez Branch.',
                'latitude' => 13.881200,
                'longitude' => 122.262500,
            ],
            [
                'name' => '[Sample] Lopez Grand Central Terminal',
                'description' => '[Sample Data] Main inter-town van terminal near the Lopez Public Market.',
                'latitude' => 13.888500,
                'longitude' => 122.261800,
            ],
        ];

        $seededStops = [];
        foreach ($stopsData as $stopItem) {
            $seededStops[$stopItem['name']] = Stop::updateOrCreate(
                ['name' => $stopItem['name']],
                [
                    'description' => $stopItem['description'],
                    'latitude' => $stopItem['latitude'],
                    'longitude' => $stopItem['longitude'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        // 3. Sample terminal operator accounts (one per sample terminal)
        $sampleOperatorPassword = env('SAMPLE_OPERATOR_PASSWORD');

        if (! empty($sampleOperatorPassword)) {
            foreach (array_values($seededStops) as $index => $stop) {
                User::updateOrCreate(
                    ['email' => sprintf('operator%d@example.com', $index + 1)],
                    [
                        'name' => '[Sample] Operator - '.$stop->name,
                        'phone' => '09*********',
                        'password' => Hash::make($sampleOperatorPassword),
                        'role' => 'operator',
                        'terminal_id' => $stop->id,
                        'is_active' => true,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        } else {
            $this->command?->warn('SAMPLE_OPERATOR_PASSWORD is not set; sample operator accounts were skipped.');
        }

        // 4. Sample Trips with departure times, fares, capacities
        $tripsData = [
            // PUP Lopez Campus Terminal Trips
            [
                'stop_name' => '[Sample] PUP Lopez Campus Terminal',
                'destination' => 'Lucena City (Grand Terminal)',
                'departure_time' => '06:00:00',
                'fare' => 140.00,
                'capacity' => 13,
                'days_of_week' => [1, 2, 3, 4, 5], // Mon-Fri
                'is_active' => true,
            ],
            [
                'stop_name' => '[Sample] PUP Lopez Campus Terminal',
                'destination' => 'Lucena City (Grand Terminal)',
                'departure_time' => '13:00:00',
                'fare' => 140.00,
                'capacity' => 13,
                'days_of_week' => [1, 2, 3, 4, 5, 6], // Mon-Sat
                'is_active' => true,
            ],
            [
                'stop_name' => '[Sample] PUP Lopez Campus Terminal',
                'destination' => 'Gumaca Town Proper',
                'departure_time' => '07:30:00',
                'fare' => 50.00,
                'capacity' => 13,
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7], // Daily
                'is_active' => true,
            ],
            [
                'stop_name' => '[Sample] PUP Lopez Campus Terminal',
                'destination' => 'Calauag Central',
                'departure_time' => '17:15:00',
                'fare' => 45.00,
                'capacity' => 13,
                'days_of_week' => [1, 2, 3, 4, 5],
                'is_active' => true,
            ],

            // Lopez Grand Central Terminal Trips
            [
                'stop_name' => '[Sample] Lopez Grand Central Terminal',
                'destination' => 'Lucena City (Grand Terminal)',
                'departure_time' => '05:30:00',
                'fare' => 140.00,
                'capacity' => 13,
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
                'is_active' => true,
            ],
            [
                'stop_name' => '[Sample] Lopez Grand Central Terminal',
                'destination' => 'Daet (Camarines Norte)',
                'departure_time' => '08:00:00',
                'fare' => 260.00,
                'capacity' => 13,
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
                'is_active' => true,
            ],
            [
                'stop_name' => '[Sample] Lopez Grand Central Terminal',
                'destination' => 'Calauag Central',
                'departure_time' => '09:00:00',
                'fare' => 45.00,
                'capacity' => 13,
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
                'is_active' => true,
            ],
            [
                'stop_name' => '[Sample] Lopez Grand Central Terminal',
                'destination' => 'Gumaca Town Proper',
                'departure_time' => '11:00:00',
                'fare' => 50.00,
                'capacity' => 13,
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
                'is_active' => true,
            ],
        ];

        foreach ($tripsData as $tripItem) {
            $stop = $seededStops[$tripItem['stop_name']];

            Trip::updateOrCreate(
                [
                    'stop_id' => $stop->id,
                    'destination' => $tripItem['destination'],
                    'departure_time' => $tripItem['departure_time'],
                ],
                [
                    'fare' => $tripItem['fare'],
                    'capacity' => $tripItem['capacity'],
                    'days_of_week' => $tripItem['days_of_week'],
                    'is_active' => $tripItem['is_active'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
