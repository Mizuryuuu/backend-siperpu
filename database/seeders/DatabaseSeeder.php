<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Jalankan dengan: php artisan migrate:fresh --seed
     */
    public function run(): void
    {
        $this->call([
            JenisDendaSeeder::class,
            PenggunaSeeder::class,
            BukuSeeder::class,
            ContohTransaksiSeeder::class,
        ]);
    }
}
