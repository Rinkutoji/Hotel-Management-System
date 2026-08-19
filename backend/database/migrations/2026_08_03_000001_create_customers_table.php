<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 05_DATABASE_DESIGN.md §4.2. The primary booker's CRM-style record - distinct
// from booking_guests (Batch 5), which is a per-stay identity snapshot with no
// FK back here. created_by -> RESTRICT: not listed explicitly in §5.3's table,
// but applying the same rule already used for every other created_by/staff-audit
// FK in the document ("staff are deactivated, not deleted") rather than
// inventing a different one for this single case.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 150);
            $table->string('email', 150)->nullable();
            $table->string('phone', 30);
            $table->string('id_type', 30)->nullable();
            $table->string('id_number', 50)->nullable();
            $table->string('nationality', 80)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('phone');
            $table->index('full_name');
            $table->index('id_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
