<?php

namespace Database\Factories;

use App\Models\Discussion;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'reportable_type' => 'discussion',
            'reportable_id' => Discussion::factory(),
            'reason' => fake()->sentence(),
        ];
    }
}
