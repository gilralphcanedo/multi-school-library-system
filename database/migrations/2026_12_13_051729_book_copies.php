<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('book_id');

            $table->string('accession_number', 100);

            $table->enum('status', [
                'available',
                'reserved',
                'borrowed',
                'unavailable',
            ])->default('available');

            $table->timestamps();

            $table->unique(['school_id', 'id']);
            $table->unique(['school_id', 'accession_number']);

            $table->index([
                'school_id',
                'book_id',
                'status',
            ]);

            $table->foreign(['school_id', 'book_id'])
                ->references(['school_id', 'id'])
                ->on('books')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_copies');
    }
};
