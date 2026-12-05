<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Country;
use App\Models\State;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/locations.json');
        if (! is_file($path)) {
            throw new RuntimeException('Missing location dataset: database/data/locations.json');
        }

        $countries = json_decode((string) file_get_contents($path), true);
        if (! is_array($countries) || $countries === []) {
            throw new RuntimeException('Location dataset is empty or invalid JSON.');
        }

        DB::transaction(function () use ($countries) {
            City::query()->delete();
            State::query()->delete();
            Country::query()->delete();

            foreach ($countries as $countryData) {
                $countryName = trim((string) ($countryData['n'] ?? ''));
                $code = strtoupper(trim((string) ($countryData['k'] ?? '')));
                if ($countryName === '' || $code === '') {
                    continue;
                }

                $country = Country::create([
                    'name' => $countryName,
                    'code' => $code,
                ]);

                foreach (($countryData['s'] ?? []) as $stateData) {
                    $stateName = trim((string) ($stateData['n'] ?? ''));
                    if ($stateName === '') {
                        continue;
                    }

                    $state = State::create([
                        'country_id' => $country->id,
                        'name' => $stateName,
                    ]);

                    $cityRows = [];
                    $seen = [];
                    foreach (($stateData['c'] ?? []) as $cityName) {
                        $cityName = trim((string) $cityName);
                        if ($cityName === '') {
                            continue;
                        }

                        $key = mb_strtolower($cityName);
                        if (isset($seen[$key])) {
                            continue;
                        }
                        $seen[$key] = true;
                        $cityRows[] = [
                            'state_id' => $state->id,
                            'name' => $cityName,
                        ];
                    }

                    if ($cityRows === []) {
                        $cityRows[] = [
                            'state_id' => $state->id,
                            'name' => $stateName,
                        ];
                    }

                    foreach (array_chunk($cityRows, 500) as $chunk) {
                        City::insert($chunk);
                    }
                }
            }
        });
    }
}
