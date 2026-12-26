<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->string('type', 12);
            $table->unsignedTinyInteger('week');
            $table->string('path')->unique();
            $table->string('original_name');
            $table->string('external_url', 2048)->nullable();
            $table->unsignedBigInteger('size');
            $table->string('status', 20)->index();
            $table->foreignId('only_academic_year_id')->nullable()->constrained('academic_years')->restrictOnDelete();
            $table->timestamps();
            $table->index(['subject_id', 'status', 'week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
