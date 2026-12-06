<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('role', 20)->default('declarant')->after('password')->index();
            $table->foreignId('department_id')->nullable()->after('role')->constrained('departments')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->after('department_id')->constrained('cities')->nullOnDelete();
            $table->string('address', 255)->nullable()->after('city_id');
            $table->string('locale', 5)->default('fr')->after('address');
            $table->boolean('is_active')->default(true)->after('locale')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropConstrainedForeignId('city_id');
            $table->dropColumn(['phone', 'role', 'address', 'locale', 'is_active']);
        });
    }
};
