<?php

namespace Database\Seeders;

use App\Models\LogisticsCrew;
use Illuminate\Database\Seeder;

class LogisticsSeeder extends Seeder
{
    /**
     * Seed logistics crew master data (external field teams without system accounts).
     */
    public function run(): void
    {
        $crews = [
            [
                'name' => 'Tim Logistik Alpha',
                'phone' => '081311110001',
            ],
            [
                'name' => 'Tim Logistik Bravo',
                'phone' => '081311110002',
            ],
            [
                'name' => 'Tim Logistik Charlie',
                'phone' => '081311110003',
            ],
        ];

        foreach ($crews as $crew) {
            LogisticsCrew::updateOrCreate(
                ['name' => $crew['name']],
                ['phone' => $crew['phone']],
            );
        }
    }
}
