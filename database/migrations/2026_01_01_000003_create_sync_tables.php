<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sync_checkpoints', function (Blueprint $table) {
            $table->string('source')->primary();
            $table->string('cursor')->nullable();
            $table->timestamps();
        });
        Schema::create('sync_runs', function (Blueprint $table) {
            $table->id();
            $table->string('source');
            $table->string('status');
            $table->unsignedInteger('records')->default(0);
            $table->timestamps();
            $table->index(['source', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_runs');
        Schema::dropIfExists('sync_checkpoints');
    }
};
