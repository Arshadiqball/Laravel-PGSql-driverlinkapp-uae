<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Log;

class ManufacturerIconsSeeder extends Seeder
{
    public function run()
    {
        $uploadDisk = config('global.upload_bucket');
        $uploadDir = config('global.master_icons_upload_dir');
        $basePath = database_path('seeders/carMake');

        $manufacturers = DB::table('manufacturers')->get();

        $this->command->info("Found {$manufacturers->count()} manufacturers...");

        foreach ($manufacturers as $manufacturer) {
            $fileName = $manufacturer->logo;

            if (!$fileName) {
                Log::warning("Manufacturer ID {$manufacturer->id} has no logo filename.");
                continue;
            }

            $filePath = $basePath . '/' . $fileName;

            if (!file_exists($filePath)) {
                Log::warning("File not found for manufacturer ID {$manufacturer->id}: {$filePath}");
                continue;
            }

            $newFileName = time() . '_' . uniqid() . '.' . pathinfo($filePath, PATHINFO_EXTENSION);

            $path = Storage::disk($uploadDisk)->putFileAs(
                $uploadDir,
                new File($filePath),
                $newFileName,
                'public'
            );

            $fileUrl = Storage::disk($uploadDisk)->url($path);

            DB::table('manufacturers')
                ->where('id', $manufacturer->id)
                ->update(['logo' => $fileUrl]);

            $this->command->info(" Uploaded & updated logo for manufacturer ID {$manufacturer->id}");
        }

        $this->command->info('All manufacturer logos processed successfully!');
    }
}
