<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

// 05_DATABASE_DESIGN.md §4.6. One review per stay - booking_id is UNIQUE,
// enforcing that uniqueness at the schema level, not left to application
// validation alone. booking_id CASCADE (meaningless without the stay);
// customer_id RESTRICT ("consistent with the rest," per §5.3). approved_by
// -> RESTRICT: same staff-audit-FK pattern as elsewhere, not an explicit
// row in §5.3 but consistent with every other approved_by/processed_by/
// created_by FK in this document.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->boolean('is_approved')->default(false);
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index('is_approved');
        });

        DB::statement(
            "ALTER TABLE reviews ADD CONSTRAINT chk_reviews_rating ".
            "CHECK (rating BETWEEN 1 AND 5)"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
