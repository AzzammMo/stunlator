<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Models\Province;

class RegencySeeder extends Seeder
{
    public function run(): void
    {
        $provinces = Province::all();

        foreach ($provinces as $province) {
            $response = Http::withoutVerifying()
                ->get("https://emsifa.github.io/api-wilayah-indonesia/api/regencies/{$province->code}.json");

            foreach ($response->json() as $r) {
                DB::table('regencies')->insert([
                    'province_id' => $province->id,
                    'code' => $r['id'],
                    'name' => $r['name'],
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
        }
    }
}
