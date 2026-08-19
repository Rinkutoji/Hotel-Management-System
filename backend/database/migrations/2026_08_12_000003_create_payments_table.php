<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

// 05_DATABASE_DESIGN.md §4.5. One settlement event against a booking.
//
// payment_method_id is NOT NULL; payment_provider_id IS nullable - preserves
// the frozen method/provider split (06_API_STANDARDS.md §15.13-14): method is
// how the money moved (Cash/KHQR/Bank Transfer), provider is which
// institution (Bakong/ABA/...), and Cash genuinely has no provider. Whether a
// provider is actually required for a given method is driven by
// payment_methods.requires_provider at the application layer (§6.2) - not
// something this migration enforces, since it's a cross-table condition
// CHECK cannot express.
//
// amount is always the canonical USD-equivalent value everything else in the
// system depends on. currency/exchange_rate/amount_tendered exist
// specifically for cash paid in a non-USD currency (KHR) - amount_tendered
// is what was physically received, exchange_rate is what converted it, both
// locked in at the transaction rather than recomputed later.
//
// All four FKs RESTRICT on delete: financial records are immutable - this
// table has no soft-delete column and no UPDATE path for corrections is
// implied by this migration; that's a service-layer/refund-flow concern for
// a later phase, not a schema one.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->foreignId('payment_provider_id')->nullable()->constrained('payment_providers')->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->char('currency', 3)->default('USD');
            $table->decimal('exchange_rate', 10, 4)->default(1.0000);
            $table->decimal('amount_tendered', 12, 2)->nullable();
            $table->string('status', 20)->default('completed');
            $table->string('reference_number', 100)->nullable();
            $table->timestamp('paid_at');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('booking_id');
            $table->index('payment_method_id');
            $table->index('payment_provider_id');
            $table->index(['status', 'paid_at']);
        });

        DB::statement(
            "ALTER TABLE payments ADD CONSTRAINT chk_payments_amount ".
            "CHECK (amount > 0)"
        );
        DB::statement(
            "ALTER TABLE payments ADD CONSTRAINT chk_payments_status ".
            "CHECK (status IN ('pending','completed','failed'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
