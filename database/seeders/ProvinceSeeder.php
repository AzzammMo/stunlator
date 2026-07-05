<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ProvinceSeeder extends Seeder
{
    public function run(): void
    {
        $response = Http::withoutVerifying()
            ->get('https://emsifa.github.io/api-wilayah-indonesia/api/provinces.json');

        foreach ($response->json() as $p) {
            DB::table('provinces')->insert([
                'code' => $p['id'],
                'name' => $p['name'],
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
    }
}
