<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });

        Schema::create('telegram_targets', function (Blueprint $table): void {
            $table->id();
            $table->string('scope_type', 10);
            $table->unsignedBigInteger('scope_id');
            $table->string('chat_id', 100);
            $table->unique(['scope_type', 'scope_id']);
        });

        Schema::create('download_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('material_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->index();
            $table->index(['material_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('download_logs');
        Schema::dropIfExists('telegram_targets');
        Schema::dropIfExists('settings');
    }
};
