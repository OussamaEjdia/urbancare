<?php

use App\Enums\ReactionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('report_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('comment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->enum('reaction_type', array_column(ReactionType::cases(), 'value'));
            $table->timestamps();
            $table->unique(['user_id', 'report_id']);
            $table->unique(['user_id', 'comment_id']);
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('reactions');
    }
};
