<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookCopy>
 */
class BookCopyFactory extends Factory
{
    protected $model = BookCopy::class;

    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'school_id' => function (array $attributes) {
                return Book::query()
                    ->findOrFail($attributes['book_id'])
                    ->school_id;
            },
            'accession_number' => fake()
                ->unique()
                ->bothify('ACC-########'),
            'status' => 'available',
        ];
    }

    public function forBook(Book $book): static
    {
        return $this->state(fn () => [
            'school_id' => $book->school_id,
            'book_id' => $book->id,
        ]);
    }

    public function borrowed(): static
    {
        return $this->state(fn () => [
            'status' => 'borrowed',
        ]);
    }

    public function reserved(): static
    {
        return $this->state(fn () => [
            'status' => 'reserved',
        ]);
    }

    public function unavailable(): static
    {
        return $this->state(fn () => [
            'status' => 'unavailable',
        ]);
    }
}
