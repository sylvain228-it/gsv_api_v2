<?php

namespace Database\Factories;

use App\Models\BrandingColor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BrandingColor>
 */
class BrandingColorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'primary_color' => fake()->hexColor(),
            'secondary_color' => fake()->hexColor(),
            'success_color' => fake()->hexColor(),
            'error_color' => fake()->hexColor(),
            'btn_color' => fake()->hexColor(),
            'table_row_color' => fake()->hexColor(),
            'saved_code' => 'brac_'.fake()->unique()->uuid(),
        ];
    }
}
