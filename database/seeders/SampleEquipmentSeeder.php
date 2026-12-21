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
            ['Wireless Microphone Set', 'Audio', 4, 'Two handheld microphones with receiver and AA batteries.', 'wireless-microphone-set'],
            ['Bluetooth Speaker', 'Audio', 5, 'Rechargeable speaker for small rooms, about 10 hours per charge.', 'bluetooth-speaker'],
            ['Video Camera', 'Photography', 2, 'Full HD camcorder with 64GB SD card, battery and charger.', 'video-camera'],
            ['Ring Light', 'Photography', 3, '18-inch LED ring light with stand and phone holder.', 'ring-light'],
            ['iPad Tablet', 'Computing', 8, '10.9-inch tablet with case and USB-C charger.', 'ipad-tablet'],
            ['Portable Whiteboard', 'Presentation', 3, 'Double-sided board on wheels with markers and eraser.', 'portable-whiteboard'],
            ['HDMI Cable 5m', 'Accessories', 12, 'For connecting a laptop to a projector or TV.', 'hdmi-cable-5m'],
            ['Power Bank', 'Accessories', 8, '20,000mAh power bank with USB-C and USB-A ports.', 'power-bank'],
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
