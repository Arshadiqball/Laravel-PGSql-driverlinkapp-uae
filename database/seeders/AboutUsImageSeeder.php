<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\CMSPage;

class AboutUsImageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $image = 'database/seeders/aboutUs.jpg';

        if (file_exists(base_path($image))) {
            $fileName = time() . '_' . uniqid() . '.' . pathinfo($image, PATHINFO_EXTENSION);

            $path = Storage::disk(config('global.upload_bucket'))->putFileAs(
                config('global.master_icons_upload_dir'),
                new \Illuminate\Http\File(base_path($image)),
                $fileName,
                'public'
            );

            $aboutUs = CMSPage::find(1);
            $aboutUs->image = Storage::disk(config('global.upload_bucket'))->url($path);
            $aboutUs->save();
        }
    }
}
