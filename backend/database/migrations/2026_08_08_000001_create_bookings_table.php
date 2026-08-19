<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

// 05_DATABASE_DESIGN.md §4.4 - the central transactional entity, and the
// table the whole double-booking-prevention design exists around. Column
// order follows the doc's table top to bottom.
//
// room_type_id is NOT NULL, room_id IS nullable: the type-then-assign model
// (09_CODING_STANDARDS.md §2/§3.7) - a booking always names what was sold,
// not always which physical unit yet. room_id -> SET NULL on delete: unassign
// the room, never destroy the booking itself.
//
// rate_per_night/subtotal/tax_amount/discount_amount/total_amount are all
// locked at booking time, not derived live from room_types/tax_types on read
// - see §9.2's design rationale for why this denormalization is deliberate,
// not an oversight (a later price change must never alter an existing
// booking's numbers).
//
// The overlap-prevention check itself (row locking inside a transaction) is
// application-layer logic per §6.2 - it lives in the Booking Service built in
// a later phase, not in this migration. What belongs here, and is included,
// is the indexing that check depends on to actually be fast under load.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 20)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('room_type_id')->constrained('room_types')->restrictOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->date('check_in_date');
            $table->date('check_out_date');
            $table->timestamp('actual_check_in_at')->nullable();
            $table->timestamp('actual_check_out_at')->nullable();
            $table->unsignedTinyInteger('adults')->default(1);
            $table->unsignedTinyInteger('children')->default(0);
            $table->string('status', 20)->default('pending');
            $table->decimal('rate_per_night', 10, 2);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('tax_amount', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2);
            $table->boolean('deposit_required')->default(false);
            $table->decimal('deposit_amount', 10, 2)->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('customer_id');
            $table->index(['room_id', 'check_in_date', 'check_out_date']);
            $table->index(['room_type_id', 'check_in_date', 'check_out_date']);
            $table->index(['status', 'check_in_date']);
            $table->index(['status', 'check_out_date']);
        });

        DB::statement(
            "ALTER TABLE bookings ADD CONSTRAINT chk_bookings_dates ".
            "CHECK (check_out_date > check_in_date)"
        );
        DB::statement(
            "ALTER TABLE bookings ADD CONSTRAINT chk_bookings_adults ".
            "CHECK (adults >= 1)"
        );
        DB::statement(
            "ALTER TABLE bookings ADD CONSTRAINT chk_bookings_status ".
            "CHECK (status IN ('pending','confirmed','checked_in','checked_out','cancelled','no_show'))"
        );
        DB::statement(
            "ALTER TABLE bookings ADD CONSTRAINT chk_bookings_deposit ".
            "CHECK (deposit_amount IS NULL OR deposit_amount <= total_amount)"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
