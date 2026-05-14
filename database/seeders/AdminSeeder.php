<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        \App\Models\Administrador::firstOrCreate(
            ['email' => 'admin@pdformatter.com'],
            [
                'nombre'   => 'Administrador',
                'password' => bcrypt('password'),
            ]
        );
    }
}
