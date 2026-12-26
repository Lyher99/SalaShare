<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('faculty_id')->nullable()->constrained()->restrictOnDelete();
            $table->index(['faculty_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['faculty_id', 'role']);
            $table->dropConstrainedForeignId('faculty_id');
        });
    }
};
