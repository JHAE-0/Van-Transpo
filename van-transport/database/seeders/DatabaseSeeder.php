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
        // 1. Admin account from .env
        $adminEmail = env('ADMIN_EMAIL');
        $adminPassword = env('ADMIN_PASSWORD');

        if (empty($adminEmail) || empty($adminPassword)) {
            throw new RuntimeException('ADMIN_EMAIL and ADMIN_PASSWORD must be configured in .env before running seeds.');
        }

        User::updateOrCreate(
            ['email' => strtolower($adminEmail)],
            [
                'name' => 'System Administrator',
                'password' => Hash::make($adminPassword),
                'role' => 'admin',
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
            [
                'name' => '[Sample] Lopez Town Plaza Stop',
                'description' => '[Sample Data] Designated commuter waiting area adjacent to Lopez Municipal Hall and Town Plaza.',
                'latitude' => 13.886000,
                'longitude' => 122.260500,
            ],
            [
                'name' => '[Sample] Maharlika Highway Junction Stop',
                'description' => '[Sample Data] Highway crossing stop for northbound and southbound provincial van transit.',
                'latitude' => 13.879000,
                'longitude' => 122.257000,
            ],
            [
                'name' => '[Sample] Brgy. Magsaysay Crossing Stop',
                'description' => '[Sample Data] Coastal highway junction stop connecting rural barangays and coastal transit.',
                'latitude' => 13.892000,
                'longitude' => 122.265000,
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

        // 3. Sample Trips with departure times, fares, capacities
        $tripsData = [
            // PUP Lopez Campus Terminal Trips
            [
                'stop_name' => '[Sample] PUP Lopez Campus Terminal',
                'destination' => 'Lucena City (Grand Terminal)',
                'departure_time' => '06:00:00',
                'fare' => 140.00,
                'capacity' => 14,
                'days_of_week' => [1, 2, 3, 4, 5], // Mon-Fri
                'is_active' => true,
            ],
            [
                'stop_name' => '[Sample] PUP Lopez Campus Terminal',
                'destination' => 'Lucena City (Grand Terminal)',
                'departure_time' => '13:00:00',
                'fare' => 140.00,
                'capacity' => 14,
                'days_of_week' => [1, 2, 3, 4, 5, 6], // Mon-Sat
                'is_active' => true,
            ],
            [
                'stop_name' => '[Sample] PUP Lopez Campus Terminal',
                'destination' => 'Gumaca Town Proper',
                'departure_time' => '07:30:00',
                'fare' => 50.00,
                'capacity' => 14,
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7], // Daily
                'is_active' => true,
            ],
            [
                'stop_name' => '[Sample] PUP Lopez Campus Terminal',
                'destination' => 'Calauag Central',
                'departure_time' => '17:15:00',
                'fare' => 45.00,
                'capacity' => 14,
                'days_of_week' => [1, 2, 3, 4, 5],
                'is_active' => true,
            ],

            // Lopez Grand Central Terminal Trips
            [
                'stop_name' => '[Sample] Lopez Grand Central Terminal',
                'destination' => 'Lucena City (Grand Terminal)',
                'departure_time' => '05:30:00',
                'fare' => 140.00,
                'capacity' => 16,
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
                'is_active' => true,
            ],
            [
                'stop_name' => '[Sample] Lopez Grand Central Terminal',
                'destination' => 'Daet (Camarines Norte)',
                'departure_time' => '08:00:00',
                'fare' => 260.00,
                'capacity' => 14,
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
                'is_active' => true,
            ],
            [
                'stop_name' => '[Sample] Lopez Grand Central Terminal',
                'destination' => 'Calauag Central',
                'departure_time' => '09:00:00',
                'fare' => 45.00,
                'capacity' => 14,
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
                'is_active' => true,
            ],
            [
                'stop_name' => '[Sample] Lopez Grand Central Terminal',
                'destination' => 'Gumaca Town Proper',
                'departure_time' => '11:00:00',
                'fare' => 50.00,
                'capacity' => 14,
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
                'is_active' => true,
            ],

            // Lopez Town Plaza Stop Trips
            [
                'stop_name' => '[Sample] Lopez Town Plaza Stop',
                'destination' => 'Lucena City (Grand Terminal)',
                'departure_time' => '07:00:00',
                'fare' => 140.00,
                'capacity' => 14,
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
                'is_active' => true,
            ],
            [
                'stop_name' => '[Sample] Lopez Town Plaza Stop',
                'destination' => 'Hondagua Port',
                'departure_time' => '08:30:00',
                'fare' => 35.00,
                'capacity' => 12,
                'days_of_week' => [1, 2, 3, 4, 5, 6],
                'is_active' => true,
            ],

            // Maharlika Highway Junction Stop Trips
            [
                'stop_name' => '[Sample] Maharlika Highway Junction Stop',
                'destination' => 'Lucena City (Grand Terminal)',
                'departure_time' => '06:45:00',
                'fare' => 140.00,
                'capacity' => 14,
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
                'is_active' => true,
            ],
            [
                'stop_name' => '[Sample] Maharlika Highway Junction Stop',
                'destination' => 'Daet (Camarines Norte)',
                'departure_time' => '08:45:00',
                'fare' => 260.00,
                'capacity' => 14,
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
                'is_active' => true,
            ],

            // Brgy. Magsaysay Crossing Stop Trips
            [
                'stop_name' => '[Sample] Brgy. Magsaysay Crossing Stop',
                'destination' => 'Calauag Central',
                'departure_time' => '07:15:00',
                'fare' => 40.00,
                'capacity' => 14,
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
                'is_active' => true,
            ],
            [
                'stop_name' => '[Sample] Brgy. Magsaysay Crossing Stop',
                'destination' => 'Gumaca Town Proper',
                'departure_time' => '08:15:00',
                'fare' => 55.00,
                'capacity' => 14,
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
