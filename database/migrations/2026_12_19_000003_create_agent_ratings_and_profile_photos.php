<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('profile_photo_path')->nullable();
        });

        Schema::create('agent_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('citizen_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('agent_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('report_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('service_quality');
            $table->unsignedTinyInteger('communication');
            $table->unsignedTinyInteger('response_time');
            $table->unsignedTinyInteger('professionalism');
            $table->unsignedTinyInteger('satisfaction');
            $table->decimal('overall_rating', 3, 2);
            $table->text('comment')->nullable();
            $table->timestamp('review_hidden_at')->nullable();
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('moderation_reason', 500)->nullable();
            $table->timestamps();
            $table->unique(['citizen_id', 'report_id']);
            $table->index(['agent_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_ratings');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('profile_photo_path');
        });
    }
};
