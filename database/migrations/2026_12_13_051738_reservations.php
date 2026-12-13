<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('book_id');

            $table->enum('status', [
                'pending',
                'approved',
                'ready_for_pickup',
                'fulfilled',
                'rejected',
                'cancelled',
                'expired',
            ])->default('pending');

            $table->timestamp('requested_at')->useCurrent();

            $table->unsignedBigInteger('reviewed_by')->nullable();

            $table->timestamp('reviewed_at')->nullable();

            $table->unsignedBigInteger('allocated_copy_id')->nullable();

            $table->timestamp('pickup_expires_at')->nullable();

            $table->timestamps();

            $table->unique(['school_id', 'id']);

            // A physical copy can be allocated
            // to only one reservation at a time.
            $table->unique(['school_id', 'allocated_copy_id']);

            $table->index([
                'school_id',
                'book_id',
                'status',
                'requested_at',
                'id',
            ]);

            $table->index([
                'school_id',
                'user_id',
                'status',
            ]);

            // Reservation owner must be a member
            // of the same school.
            $table->foreign(['school_id', 'user_id'])
                ->references(['school_id', 'user_id'])
                ->on('school_members')
                ->cascadeOnDelete();

            // Book must belong to the same school.
            $table->foreign(['school_id', 'book_id'])
                ->references(['school_id', 'id'])
                ->on('books')
                ->cascadeOnDelete();

            // Reviewer must also be a member
            // of the same school.
            $table->foreign(['school_id', 'reviewed_by'])
                ->references(['school_id', 'user_id'])
                ->on('school_members')
                ->restrictOnDelete();

            // Allocated copy must belong
            // to the same school.
            $table->foreign(['school_id', 'allocated_copy_id'])
                ->references(['school_id', 'id'])
                ->on('book_copies')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
