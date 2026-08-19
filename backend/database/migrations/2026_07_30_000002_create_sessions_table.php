<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Not part of Laravel's default migration set - needed because Phase 1's
// .env sets SESSION_DRIVER=database (09_CODING_STANDARDS.md's database-driver
// choice, no Redis). 05_DATABASE_DESIGN.md §4.1 names `sessions` explicitly
// as a framework table that must exist. Content matches Laravel 10's real
// `session:table` stub exactly.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
    }
};
