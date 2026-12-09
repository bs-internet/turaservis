<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Account;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    protected $model = Equipment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'model' => fake()->bothify('Model-###'),
            'serial_no' => fake()->unique()->bothify('SN-########'),
        ];
    }
}
