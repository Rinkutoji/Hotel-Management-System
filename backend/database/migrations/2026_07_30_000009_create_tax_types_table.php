<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 05_DATABASE_DESIGN.md §4.4. calculation_order drives the compounding tax
// model (Accommodation Tax feeds into VAT, not two flat percentages of the
// same base) - see §9.7 for the reasoning and the confirmed real-world rates.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 80);
            $table->decimal('rate', 5, 2);
            $table->unsignedTinyInteger('calculation_order')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_types');
    }
};
