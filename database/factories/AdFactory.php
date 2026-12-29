<?php

namespace Database\Factories;

use App\Enums\AdPlacement;
use App\Models\Ad;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ad>
 */
class AdFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'placement' => AdPlacement::Sidebar,
            'image_path' => 'ads/example.png',
            'url' => fake()->url(),
            'position' => 0,
            'is_active' => true,
        ];
    }
}
