<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('realizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('value', 15, 2);
            $table->decimal('previous_total', 15, 2)->default(0);
            $table->decimal('new_total', 15, 2)->default(0);
            $table->date('realization_date');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['survey_id', 'realization_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('realizations');
    }
};
