<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faculties', function (Blueprint $table): void {
            $table->id();
            $table->string('name_en')->unique();
            $table->string('name_km');
            $table->timestamps();
        });

        Schema::create('majors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('faculty_id')->constrained()->restrictOnDelete();
            $table->string('name_en');
            $table->string('name_km');
            $table->unique(['faculty_id', 'name_en']);
            $table->timestamps();
        });

        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name_en');
            $table->string('name_km');
            $table->timestamps();
        });

        Schema::create('major_subject', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('major_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('year');
            $table->unsignedTinyInteger('semester');
            $table->unique(['major_id', 'subject_id', 'year', 'semester']);
        });

        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            // Inactive years use NULL so the unique index allows one active year.
            $table->boolean('is_current')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_years');
        Schema::dropIfExists('major_subject');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('majors');
        Schema::dropIfExists('faculties');
    }
};
