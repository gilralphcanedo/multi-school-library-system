<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolMember>
 */
class SchoolMemberFactory extends Factory
{
    protected $model = SchoolMember::class;

    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'user_id' => User::factory(),
            'role' => fake()->randomElement([
                'super_admin',
                'school_admin',
                'librarian',
                'student',
            ]),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => 'school_admin',
        ]);
    }

    public function librarian(): static
    {
        return $this->state(fn () => [
            'role' => 'librarian',
        ]);
    }

    public function student(): static
    {
        return $this->state(fn () => [
            'role' => 'student',
        ]);
    }

    public function superAdmin(): static
    {
        return $this->state(fn () => [
            'role' => 'super_admin',
        ]);
    }
}
