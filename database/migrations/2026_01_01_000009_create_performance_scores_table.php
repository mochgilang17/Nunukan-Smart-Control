<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('period');
            $table->string('category', 40)->default('all');
            $table->decimal('target_score', 5, 2)->default(0);
            $table->decimal('time_score', 5, 2)->nullable();
            $table->decimal('quality_score', 5, 2)->nullable();
            $table->decimal('reporting_score', 5, 2)->nullable();
            $table->decimal('sps', 5, 2)->default(0);
            $table->string('performance_status', 30)->default('poor');
            $table->boolean('is_eligible')->default(false);
            $table->json('components_used')->nullable();
            $table->json('details')->nullable();
            $table->foreignId('calculated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();

            $table->unique(['team_id', 'period', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_scores');
    }
};
