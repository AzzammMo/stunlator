<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RegencySeeder extends Seeder
{
    public function run(): void
    {
        DB::table('regencies')->insert([
            ['province_id' => 1, 'name' => 'Kabupaten Barito Selatan', 'latitude' => -1.8750, 'longitude' => 114.8333],
            ['province_id' => 1, 'name' => 'Kabupaten Barito Timur', 'latitude' => -2.0000, 'longitude' => 115.0833],
            ['province_id' => 1, 'name' => 'Kabupaten Barito Utara', 'latitude' => -0.9500, 'longitude' => 115.0833],
            ['province_id' => 1, 'name' => 'Kabupaten Gunung Mas', 'latitude' => -1.0000, 'longitude' => 113.5000],
            ['province_id' => 1, 'name' => 'Kabupaten Kapuas', 'latitude' => -2.9632, 'longitude' => 114.3852],
            ['province_id' => 1, 'name' => 'Kabupaten Katingan', 'latitude' => -1.6000, 'longitude' => 113.4167],
            ['province_id' => 1, 'name' => 'Kabupaten Kotawaringin Barat', 'latitude' => -2.6639, 'longitude' => 111.6250],
            ['province_id' => 1, 'name' => 'Kabupaten Kotawaringin Timur', 'latitude' => -2.0133, 'longitude' => 112.8999],
            ['province_id' => 1, 'name' => 'Kabupaten Lamandau', 'latitude' => -1.9000, 'longitude' => 111.2333],
            ['province_id' => 1, 'name' => 'Kabupaten Murung Raya', 'latitude' => -0.6000, 'longitude' => 114.3333],
            ['province_id' => 1, 'name' => 'Kabupaten Pulang Pisau', 'latitude' => -2.6833, 'longitude' => 114.2167],
            ['province_id' => 1, 'name' => 'Kabupaten Seruyan', 'latitude' => -2.3333, 'longitude' => 112.2500],
            ['province_id' => 1, 'name' => 'Kabupaten Sukamara', 'latitude' => -2.6261, 'longitude' => 111.2307],
            ['province_id' => 1, 'name' => 'Kota Palangka Raya', 'latitude' => -2.2096, 'longitude' => 113.9213],
        ]);
    }
}
