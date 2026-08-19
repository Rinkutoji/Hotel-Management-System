<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

// 05_DATABASE_DESIGN.md §4.3. Date-ranged unavailability, independent of
// bookings - this is the table that makes room-type/room availability search
// correct: without it, a room scheduled for maintenance would still appear
// bookable. room_id is NOT NULL (unlike bookings.room_id, which is nullable
// pending assignment) - a block always names a specific physical room, there's
// no "block a type, assign the room later" concept the way bookings has.
// created_by is also NOT NULL: blocking a room is always a deliberate staff
// action, never a system-inferred one.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('block_type', 20);
            $table->text('reason')->nullable();
            // created_by -> RESTRICT: not listed explicitly in §5.3's table
            // (only room_blocks.room_id is), but applying the same "staff are
            // deactivated, not deleted" rule already used for every other
            // staff-audit FK in the document (§5.3's bookings.created_by row),
            // exactly as done for customers.created_by in Batch 2.
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['room_id', 'start_date', 'end_date']);
        });

        DB::statement(
            "ALTER TABLE room_blocks ADD CONSTRAINT chk_room_blocks_end_after_start ".
            "CHECK (end_date > start_date)"
        );
        DB::statement(
            "ALTER TABLE room_blocks ADD CONSTRAINT chk_room_blocks_block_type ".
            "CHECK (block_type IN ('maintenance','renovation','owner_use','other'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('room_blocks');
    }
};
