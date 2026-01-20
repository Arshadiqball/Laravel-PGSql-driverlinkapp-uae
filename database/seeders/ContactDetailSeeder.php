<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ContactDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ContactDetailSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ContactDetail::truncate();

        $localIcons = [
            'database/seeders/icons/facebook.png',
            'database/seeders/icons/x.png',
            'database/seeders/icons/insta.png',
            'database/seeders/icons/youtube.png',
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

        $contacts = [
            [
                'name' => 'Facebook',
                'value' => 'https://facebook.com/example',
                'icon' => $iconUrls[0] ?? '',
                'status' => 1,
            ],
            [
                'name' => 'Twitter',
                'value' => 'https://twitter.com/example',
                'icon' => $iconUrls[1] ?? '',
                'status' => 1,
            ],
            [
                'name' => 'Instagram',
                'value' => 'https://instagram.com/example',
                'icon' => $iconUrls[2] ?? '',
                'status' => 1,
            ],
            [
                'name' => 'YouTube',
                'value' => 'https://youtube.com/@example',
                'icon' => $iconUrls[3] ?? '',
                'status' => 1,
            ],
            [
                'name' => 'email',
                'value' => 'support@drivelink.io',
                'status' => 1,
            ],
        ];

        foreach ($contacts as $contact) {
            ContactDetail::create($contact);
        }
    }
}
