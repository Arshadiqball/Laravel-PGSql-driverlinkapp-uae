<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\CMSPage;

class CMSPageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        CMSPage::truncate();
    
        $pages = [
            [
                'title' => 'About Us',
                'content' => 'This is the About Us page content.',
                'status' => 'Published',
            ],
            [
                'title' => 'Privacy Policy',
                'content' => 'This is the Privacy Policy page content.',
                'status' => 'Published',
            ],
            [
                'title' => 'Terms and Conditions',
                'content' => 'This is the Terms and Conditions page content.',
                'status' => 'Draft',
            ],
            [
                'title' => 'FAQs',
                'content' => 'This is the FAQs page content.',
                'status' => 'Published',
            ],
        ];

        foreach ($pages as $page) {
            CMSPage::create($page);
        }
    }
}
