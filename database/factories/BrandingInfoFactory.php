<?php

namespace Database\Factories;

use App\Models\BrandingInfo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BrandingInfo>
 */
class BrandingInfoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'phone' => fake()->unique()->numerify('########'),
            'adresse' => fake()->address(),
            'saved_code' => 'brai_'.fake()->unique()->uuid(),
        ];
    }
}
