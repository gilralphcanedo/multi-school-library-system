<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    protected $model = School::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->randomElement([
                'Central High School',
                'North Elementary School',
                'South Integrated School',
                'West Academy',
                'East Science High School',
            ]),
            'code' => strtoupper(fake()->unique()->bothify('SCH-####')),
        ];
    }
}
