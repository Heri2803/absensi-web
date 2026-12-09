<?php

namespace Database\Seeders;

use App\Models\JobToolMapping;
use App\Models\User;
use Illuminate\Database\Seeder;

class JobToolMappingSeeder extends Seeder
{
    /**
     * Contoh mapping tool per karyawan (M16). Ditujukan ke Dewi (Social Media
     * Specialist) sebagai contoh; di instalasi nyata Manager/Super Admin yang
     * menambahkan tools tiap karyawan.
     */
    public function run(): void
    {
        $dewi = User::where('email', 'dewi@absensi.test')->first();

        if (! $dewi) {
            return;
        }

        $tools = [
            ['nama_tool' => 'Meta Ads Manager', 'url_domain' => 'business.facebook.com'],
            ['nama_tool' => 'TikTok Ads', 'url_domain' => 'ads.tiktok.com'],
            ['nama_tool' => 'Google Ads', 'url_domain' => 'ads.google.com'],
            ['nama_tool' => 'Google Analytics', 'url_domain' => 'analytics.google.com'],
            ['nama_tool' => 'Canva', 'url_domain' => 'canva.com'],
        ];

        foreach ($tools as $tool) {
            JobToolMapping::updateOrCreate(
                ['user_id' => $dewi->id, 'url_domain' => $tool['url_domain']],
                ['nama_tool' => $tool['nama_tool'], 'is_active' => true]
            );
        }
    }
}
