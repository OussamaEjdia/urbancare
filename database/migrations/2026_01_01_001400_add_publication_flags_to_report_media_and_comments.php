<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_images', function (Blueprint $table) {
            $table->boolean('is_public')->default(false);
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->boolean('is_public')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('report_images', function (Blueprint $table) {
            $table->dropColumn('is_public');
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->dropColumn('is_public');
        });
    }
};
