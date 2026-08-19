<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

// 05_DATABASE_DESIGN.md §4.5. Money returned against a specific prior
// payment - payment_id and booking_id both NOT NULL (booking_id is a
// deliberate "path-through" denormalization for query convenience, same
// pattern/reasoning as invoices.booking_id - see §9.5's rationale on
// write-once rows carrying no update-anomaly risk). currency/exchange_rate/
// amount_tendered mirror payments' exact semantics, for the same reason:
// a refund on a KHR cash payment needs the same locked-in conversion record.
// processed_by -> RESTRICT: not spelled out as its own row in §5.3, but
// covered both by the broad "refunds.*" RESTRICT rule there and by the same
// staff-audit-FK pattern applied consistently elsewhere in this document.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->restrictOnDelete();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->char('currency', 3)->default('USD');
            $table->decimal('exchange_rate', 10, 4)->default(1.0000);
            $table->decimal('amount_tendered', 12, 2)->nullable();
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('processed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index('payment_id');
            $table->index('booking_id');
        });

        DB::statement(
            "ALTER TABLE refunds ADD CONSTRAINT chk_refunds_amount ".
            "CHECK (amount > 0)"
        );
        DB::statement(
            "ALTER TABLE refunds ADD CONSTRAINT chk_refunds_status ".
            "CHECK (status IN ('pending','completed','rejected'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
