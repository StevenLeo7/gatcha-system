<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\GachaEvent;
use App\Models\GachaItem;

class GachaEventSeeder extends Seeder
{
    public function run(): void
    {
        $event = GachaEvent::create([
            'name' => 'Summer Gacha Event',
            'is_active' => true,
        ]);

        $items = [
            ['name' => 'Legendary Sword', 'rarity' => 'legendary', 'drop_rate' => 1.00],
            ['name' => 'Rare Shield', 'rarity' => 'rare', 'drop_rate' => 19.00],
            ['name' => 'Common Potion', 'rarity' => 'common', 'drop_rate' => 80.00],
        ];

        foreach ($items as $item) {
            $event->items()->create($item);
        }
    }
}
