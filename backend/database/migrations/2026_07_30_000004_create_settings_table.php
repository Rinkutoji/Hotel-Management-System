<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 05_DATABASE_DESIGN.md §4.6: single-row table, id always 1, enforced at the
// application layer (not a schema-level constraint - see 09_CODING_STANDARDS.md
// §6.2 for why MySQL can't express "at most one row" declaratively).
// tax_rate/tax_inclusive deliberately absent - tax is modeled entirely through
// tax_types/booking_taxes; see the note in §4.6 for why keeping both would
// create two conflicting sources of truth.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('hotel_name', 150);
            $table->string('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('logo_path')->nullable();
            $table->time('check_in_time')->default('14:00:00');
            $table->time('check_out_time')->default('12:00:00');
            $table->char('currency', 3)->default('USD');
            $table->string('timezone', 50)->default('Asia/Phnom_Penh');
            $table->boolean('deposit_default_required')->default(false);
            $table->decimal('deposit_default_percentage', 5, 2)->nullable();
            $table->unsignedSmallInteger('cancellation_window_hours')->nullable();
            $table->decimal('cancellation_fee_percentage', 5, 2)->nullable();
            $table->unsignedTinyInteger('min_stay_nights')->nullable();
            $table->unsignedTinyInteger('max_stay_nights')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
