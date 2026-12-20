<?php

namespace Database\Seeders;

use App\Models\Equipment;
use Illuminate\Database\Seeder;

/** Pilihan: php artisan db:seed --class=SampleEquipmentSeeder. Item yang sudah wujud tidak diubah. */
class SampleEquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['LCD Projector', 'Presentation', 5, 'Full HD projector with HDMI cable and remote.', 'lcd-projector'],
            ['Portable Projector Screen', 'Presentation', 3, '80-inch tripod screen.', 'portable-projector-screen'],
            ['Wireless Presenter', 'Presentation', 8, 'Slide clicker with USB receiver.', 'wireless-presenter'],
            ['DSLR Camera', 'Photography', 2, 'Camera body, 18-55mm lens, battery and charger.', 'dslr-camera'],
            ['Camera Tripod', 'Photography', 4, 'Adjustable aluminium tripod.', 'camera-tripod'],
            ['Portable PA System', 'Audio', 2, 'Speaker with two wireless microphones.', 'portable-pa-system'],
            ['Laptop', 'Computing', 6, 'Windows laptop with charger.', 'laptop'],
            ['Extension Cable 10m', 'Accessories', 10, 'Four-socket extension reel.', 'extension-cable-10m'],
        ];
        foreach ($items as [$name, $category, $quantity, $description, $image]) {
            Equipment::firstOrCreate(['name' => $name], [
                'category' => $category,
                'quantity' => $quantity,
                'description' => $description,
                'image_path' => "images/equipment/{$image}.svg",
            ]);
        }
    }
}
