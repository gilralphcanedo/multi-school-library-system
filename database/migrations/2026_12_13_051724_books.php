<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('school_id');

            $table->string('title');
            $table->string('author')->nullable();
            $table->string('isbn', 20)->nullable();

            $table->timestamps();

            $table->unique(['school_id', 'id']);
            $table->unique(['school_id', 'isbn']);

            $table->index(['school_id', 'title']);

            $table->foreign('school_id')
                ->references('id')
                ->on('schools')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
