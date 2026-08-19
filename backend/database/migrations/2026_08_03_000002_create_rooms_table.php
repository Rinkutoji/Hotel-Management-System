<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

// 05_DATABASE_DESIGN.md §4.3. status is VARCHAR + a named CHECK constraint,
// deliberately not a native MySQL ENUM - 09_CODING_STANDARDS.md §3.4: avoids
// ENUM's alteration quirks and keeps validation ORM/backed-enum-friendly.
// room_type_id -> RESTRICT (§5.3): never orphan booking history through it.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_type_id')->constrained('room_types')->restrictOnDelete();
            $table->string('room_number', 20)->unique();
            $table->string('floor', 10)->nullable();
            $table->string('status', 20)->default('available');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('room_type_id');
            $table->index('status');
        });

        DB::statement(
            "ALTER TABLE rooms ADD CONSTRAINT chk_rooms_status ".
            "CHECK (status IN ('available','reserved','occupied','cleaning','maintenance'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
