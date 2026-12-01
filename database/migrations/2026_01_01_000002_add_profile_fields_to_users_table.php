<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique()->after('name');
            $table->string('role', 20)->default('operator')->after('password');
            $table->foreignId('team_id')->nullable()->after('role')->constrained('teams')->nullOnDelete();
            $table->string('jabatan', 100)->nullable()->after('team_id');
            $table->string('phone', 25)->nullable()->after('jabatan');
            $table->boolean('is_active')->default(true)->after('phone');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['team_id']);
            $table->dropColumn(['username', 'role', 'team_id', 'jabatan', 'phone', 'is_active', 'last_login_at']);
        });
    }
};
