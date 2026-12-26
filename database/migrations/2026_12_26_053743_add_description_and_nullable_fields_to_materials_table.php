<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materials', function (Blueprint $table): void {
            $table->text('description')->nullable()->after('title');
            $table->unsignedTinyInteger('week')->nullable()->change();
            $table->string('path')->nullable()->change();
            $table->string('original_name')->nullable()->change();
            $table->unsignedBigInteger('size')->default(0)->change();
        });

        Schema::table('video_uploads', function (Blueprint $table): void {
            $table->text('description')->nullable()->after('title');
            $table->unsignedTinyInteger('week')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('video_uploads', function (Blueprint $table): void {
            $table->dropColumn('description');
            $table->unsignedTinyInteger('week')->nullable(false)->change();
        });

        Schema::table('materials', function (Blueprint $table): void {
            $table->dropColumn('description');
            $table->unsignedTinyInteger('week')->nullable(false)->change();
            $table->string('path')->nullable(false)->change();
            $table->string('original_name')->nullable(false)->change();
            $table->unsignedBigInteger('size')->default(0)->change();
        });
    }
};
