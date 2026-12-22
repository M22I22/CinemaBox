<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Cinema;

class CinemaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Cinema::create([
            'name' => 'Cinema 1',
            'capacity' => 30
        ]);

        Cinema::create([
            'name' => 'Cinema 2',
            'capacity' => 30
        ]);

        Cinema::create([
            'name' => 'Cinema 3',
            'capacity' => 30
        ]);

        Cinema::create([
            'name' => 'Cinema 4',
            'capacity' => 30
        ]);
    }
}
