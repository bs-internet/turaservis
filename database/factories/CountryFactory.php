<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Status;
use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Country>
 */
class CountryFactory extends Factory
{
    public function definition(): array
    {
        return [
            // Seed'deki ülkelerle (ör. TR) çakışmasın: tabloda olmayan bir kod.
            'code' => function (): string {
                do {
                    $code = fake()->unique()->countryCode();
                } while (Country::query()->where('code', $code)->exists());

                return $code;
            },
            // Rastgele ülke adı seed'deki "Türkiye" ile çakışıp slug hatası verebiliyordu.
            'name' => fake()->unique()->lexify('Ülke ??????'),
            'status' => Status::Active,
            'sort_order' => 0,
        ];
    }
}
