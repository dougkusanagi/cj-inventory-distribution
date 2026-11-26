<?php

namespace Database\Factories;

use App\Models\ProductAppearance;
use App\Models\ProductColor;
use App\Models\WashType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductAppearance>
 */
class ProductAppearanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'product_color_id' => ProductColor::factory(),
            'wash_type_id' => WashType::factory(),
            'is_active' => true,
        ];
    }
}
