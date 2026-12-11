<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\LogisticsCrew;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    /**
     * Seed categories, booth/backdrop items with varied stock, and logistics crews.
     */
    public function run(): void
    {
        $booth = Category::firstOrCreate(['name' => 'Booth']);
        $backdrop = Category::firstOrCreate(['name' => 'Backdrop']);
        $accessories = Category::firstOrCreate(['name' => 'Aksesoris Event']);

        $items = [
            [
                'category_id' => $booth->id,
                'name' => 'Booth Standar 2x2',
                'description' => 'Booth pameran rangka aluminium ukuran 2x2 meter lengkap dengan meja depan.',
                'price_per_day' => 500000,
                'total_stock' => 6,
                'is_active' => true,
            ],
            [
                'category_id' => $booth->id,
                'name' => 'Booth Premium 3x3',
                'description' => 'Booth eksklusif 3x3 meter dengan pencahayaan LED dan rak display.',
                'price_per_day' => 950000,
                'total_stock' => 3,
                'is_active' => true,
            ],
            [
                'category_id' => $booth->id,
                'name' => 'Booth Pojok Custom 2x3',
                'description' => 'Booth sudut terbuka dua sisi cocok untuk bazar dan pameran UMKM.',
                'price_per_day' => 750000,
                'total_stock' => 2,
                'is_active' => true,
            ],
            [
                'category_id' => $backdrop->id,
                'name' => 'Backdrop Panggung 3x2',
                'description' => 'Backdrop rangka kokoh ukuran 3x2 meter untuk seminar atau pernikahan.',
                'price_per_day' => 600000,
                'total_stock' => 4,
                'is_active' => true,
            ],
            [
                'category_id' => $backdrop->id,
                'name' => 'Backdrop Photobooth 2x2',
                'description' => 'Backdrop photobooth portable ukuran 2x2 meter mudah dipasang.',
                'price_per_day' => 400000,
                'total_stock' => 5,
                'is_active' => true,
            ],
            [
                'category_id' => $backdrop->id,
                'name' => 'Backdrop LED Frame 4x3',
                'description' => 'Backdrop besar dengan bingkai LED (sementara nonaktif untuk perawatan).',
                'price_per_day' => 1500000,
                'total_stock' => 1,
                'is_active' => false,
            ],
            [
                'category_id' => $accessories->id,
                'name' => 'Meja Registrasi Lipat',
                'description' => 'Meja registrasi lipat ukuran 120x60 cm dengan taplak hitam.',
                'price_per_day' => 150000,
                'total_stock' => 10,
                'is_active' => true,
            ],
        ];

        foreach ($items as $item) {
            Item::firstOrCreate(
                ['name' => $item['name']],
                $item,
            );
        }

        LogisticsCrew::firstOrCreate(
            ['name' => 'Tim Logistik Alpha'],
            ['phone' => '081311110001'],
        );

        LogisticsCrew::firstOrCreate(
            ['name' => 'Tim Logistik Bravo'],
            ['phone' => '081311110002'],
        );
    }
}
