<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Location;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['code' => 'ALM_BLANCOS', 'name' => 'Almacén - Blancos'],
            ['code' => 'ALM_TERMINADOS', 'name' => 'Almacén - Terminados'],
            ['code' => 'TIENDA', 'name' => 'Tienda'],
        ];

        foreach ($data as $item) {
            Location::updateOrCreate(
                ['code' => $item['code']],
                ['name' => $item['name']]
            );
        }
    }
}
