<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faculty_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('faculty_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['faculty_id', 'user_id']);
        });

        DB::table('users')
            ->whereNotNull('faculty_id')
            ->orderBy('id')
            ->get(['id', 'faculty_id'])
            ->each(function (object $user): void {
                DB::table('faculty_user')->insertOrIgnore([
                    'faculty_id' => $user->faculty_id,
                    'user_id' => $user->id,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('faculty_user');
    }
};
