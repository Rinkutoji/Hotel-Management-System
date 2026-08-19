<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 05_DATABASE_DESIGN.md §4.2. The complete occupant roster for one stay,
// including the primary guest. Deliberately NO foreign key to `customers` -
// this is an immutable point-in-time identity snapshot for compliance
// purposes, copied in at booking/check-in time, not live-joined, same
// reasoning as bookings.rate_per_night being locked rather than derived.
// is_child pairs with a NULL id_number by design - many jurisdictions don't
// require formal ID for minors.
//
// No database CHECK constraint here for "exactly one is_primary per booking"
// - §6.2 places that rule at the application/service layer explicitly, since
// MySQL CHECK cannot express a cross-row "at most one per group" condition.
// Not adding one here preserves that documented boundary rather than
// pretending the database enforces something it structurally cannot.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_guests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('full_name', 150);
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_child')->default(false);
            $table->string('id_type', 30)->nullable();
            $table->string('id_number', 50)->nullable();
            $table->string('nationality', 80)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->timestamps();

            $table->index('booking_id');
            $table->index('id_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_guests');
    }
};
