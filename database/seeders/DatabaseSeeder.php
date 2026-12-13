<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Organization;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $organizations = [
            [
                'name' => 'X Education Group',
                'schools' => [
                    ['name' => 'X National High School', 'code' => 'X-NHS'],
                    ['name' => 'X Elementary School', 'code' => 'X-ES'],
                ],
            ],
            [
                'name' => 'Y Learning Corporation',
                'schools' => [
                    ['name' => 'Y Science High School', 'code' => 'Y-SHS'],
                    ['name' => 'Y Integrated School', 'code' => 'Y-IS'],
                ],
            ],
        ];

        foreach ($organizations as $organizationData) {
            $organization = Organization::factory()->create([
                'name' => $organizationData['name'],
            ]);

            foreach ($organizationData['schools'] as $schoolData) {
                $school = School::factory()
                    ->create([
                        'organization_id' => $organization->id,
                        'name' => $schoolData['name'],
                        'code' => $schoolData['code'],
                    ]);

                $this->seedSchoolUsers($school);

                $this->seedSchoolBooks($school);
            }
        }
    }

    private function seedSchoolUsers(School $school): void
    {
        // School Administrator
        $admin = User::factory()->create([
            'name' => "{$school->name} Administrator",
            'email' => strtolower($school->code) . '.admin@example.com',
        ]);

        SchoolMember::factory()
            ->admin()
            ->create([
                'school_id' => $school->id,
                'user_id' => $admin->id,
            ]);

        // Librarian
        $librarian = User::factory()->create([
            'name' => "{$school->name} Librarian",
            'email' => strtolower($school->code) . '.librarian@example.com',
        ]);

        SchoolMember::factory()
            ->librarian()
            ->create([
                'school_id' => $school->id,
                'user_id' => $librarian->id,
            ]);

        // Students
        User::factory()
            ->count(5)
            ->create()
            ->each(function (User $user) use ($school) {
                SchoolMember::factory()
                    ->student()
                    ->create([
                        'school_id' => $school->id,
                        'user_id' => $user->id,
                    ]);
            });
    }

    private function seedSchoolBooks(School $school): void
    {
        $books = Book::factory()
            ->count(10)
            ->for($school)
            ->create();

        foreach ($books as $book) {
            BookCopy::factory()
                ->count(fake()->numberBetween(2, 5))
                ->forBook($book)
                ->create();
        }
    }
}
