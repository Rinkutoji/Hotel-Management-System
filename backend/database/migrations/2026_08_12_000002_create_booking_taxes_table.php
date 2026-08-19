<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 05_DATABASE_DESIGN.md §4.4. The tax breakdown actually applied to one
// booking, locked in at booking time (taxable_base and rate_applied are both
// snapshotted, not re-derived from tax_types on read) - same locking pattern
// as bookings.rate_per_night. tax_type_id -> RESTRICT: never lose a
// historical tax reference, even if a tax_type is later deactivated.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_taxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('tax_type_id')->constrained('tax_types')->restrictOnDelete();
            $table->decimal('taxable_base', 10, 2);
            $table->decimal('rate_applied', 5, 2);
            $table->decimal('amount', 10, 2);
            $table->timestamps();

            $table->unique(['booking_id', 'tax_type_id']);
            $table->index('booking_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_taxes');
    }
};
