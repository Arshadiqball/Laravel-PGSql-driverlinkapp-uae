<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Alert;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AlertSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Alert::truncate();

        $localIcons = [
            'database/seeders/icons/obstacle.png',
            'database/seeders/icons/bad_driver.png',
            'database/seeders/icons/weather.png',
        ];

        $iconUrls = [];

        foreach ($localIcons as $filePath) {
            if (file_exists(base_path($filePath))) {
                $fileName = time() . '_' . uniqid() . '.' . pathinfo($filePath, PATHINFO_EXTENSION);

                $path = Storage::disk(config('global.upload_bucket'))->putFileAs(
                    config('global.master_icons_upload_dir'),
                    new \Illuminate\Http\File(base_path($filePath)),
                    $fileName,
                    'public'
                );

                $iconUrls[] = Storage::disk(config('global.upload_bucket'))->url($path);
            } else {
                $iconUrls[] = null;
            }
        }

        $alerts = [
            [
                'id' => 1,
                'key' => 'Obstacle Alerts',
                'icon' => $iconUrls[0] ?? '',
                'status' => 1,
                'type' => 'safety',
            ],
            [
                'id' => 2,
                'key' => 'Bad Driver Alert',
                'status' => 1,
                'icon' => $iconUrls[0] ?? '',
                'type' => 'safety',
            ],
            [
                'id' => 3,
                'key' => 'Weather Warnings',
                'status' => 1,
                'icon' => $iconUrls[0] ?? '',
                'type' => 'safety',
            ],
            [
                'id' => 4,
                'key' => '🚧 MERGE LEFT',
                'status' => 1,
                'type' => 'broadcast',
            ],
            [
                'id' => 5,
                'key' => '⚠️ WARNING',
                'status' => 1,
                'type' => 'broadcast',
            ],
            [
                'id' => 6,
                'key' => '⬅️ MERGE LEFT',
                'status' => 1,
                'type' => 'broadcast',
            ],
            [
                'id' => 7,
                'key' => '🚨 RIGHT LANE CLOSED',
                'status' => 1,
                'type' => 'broadcast',
            ],
            [
                'id' => 8,
                'key' => '🚦 SLOW DOWN',
                'status' => 1,
                'type' => 'broadcast',
            ],
            [
                'id' => 9,
                'key' => 'Call Police',
                'value' => '090078601',
                'status' => 1,
                'type' => 'sos',
            ],
            [
                'id' => 10,
                'key' => 'Call Ambulance',
                'value' => '090078601',
                'status' => 1,
                'type' => 'sos',
            ],
            [
                'id' => 11,
                'key' => 'Call Fire Help',
                'value' => '090078601',
                'status' => 1,
                'type' => 'sos',
            ],
            [
                'id' => 12,
                'key' => '🪨 Fallen Debris',
                'status' => 1,
                'type'  => 'obstacle',
                'parent_id' => 1,
            ],
            [
                'id' => 13,
                'key' => '🕳 Potholes', 
                'status' => 1,
                'type'  => 'obstacle',
                'parent_id' => 1,
            ],
            [
                'id' => 14,
                'key' => '❄️ Black Ice', 
                'status' => 1,
                'type'  => 'obstacle',
                'parent_id' => 1,
            ],
            [
                'id' => 15,
                'key' => '🚗 Stalled Vehicles', 
                'status' => 1,
                'type'  => 'obstacle',
                'parent_id' => 1,
            ],
            [
                'id' => 16,
                'key' => '🫎 Moose/Deer on the Road', 
                'status' => 1,
                'type'  => 'obstacle',
                'parent_id' => 1,
            ],
            [
                'id' => 17,
                'key' => 'Fog Ahead!', 
                'status' => 1,
                'type'  => 'weather',
                'parent_id' => 2,
            ],
            [
                'id' => 18,
                'key' => '🌨️ Hail Storm!', 
                'status' => 1,
                'type'  => 'weather',
                'parent_id' => 2,
            ],
            [
                'id' => 19,
                'key' => '🚣‍♀️ Flooding!', 
                'status' => 1,
                'type'  => 'weather',
                'parent_id' => 2,
            ],
            [
                'id' => 20,
                'key' => '🛣 Slippery Roads!', 
                'status' => 1,
                'type'  => 'weather',
                'parent_id' => 2,
            ],
            [
                'id' => 21,
                'key' => 'Condition', 
                'status' => 1,
                'type'  => 'sale',
            ],
            [
                'id' => 22,
                'key' => 'Mileage', 
                'status' => 1,
                'type'  => 'sale',
            ],
            [
                'id' => 23,
                'key' => 'Total KM', 
                'status' => 1,
                'type'  => 'sale',
            ],

        ];

        foreach ($alerts as $alert) {
            Alert::create($alert);
        }

        DB::statement("
            SELECT setval(
                pg_get_serial_sequence('alerts', 'id'),
                COALESCE((SELECT MAX(id) FROM alerts) + 1, 1),
                false
            )
        ");
    }
}
