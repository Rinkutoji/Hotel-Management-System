<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 05_DATABASE_DESIGN.md §4.5. The immutable receipt generated for exactly one
// payment - payment_id is UNIQUE, enforcing the 1:1 relationship at the
// schema level, not just as an application convention. No CHECK constraints
// on this table - none are listed in §6.1. Both FKs RESTRICT: legal/financial
// documents, per §5.3 - never deleted, never orphaned.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 30)->unique();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->foreignId('payment_id')->unique()->constrained('payments')->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->timestamp('issued_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('booking_id');
            $table->index('issued_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
