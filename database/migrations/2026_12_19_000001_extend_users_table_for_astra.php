<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 24)->default('USER')->after('password');
            $table->string('status', 20)->default('ACTIVE')->after('role');
            $table->string('preferred_locale', 5)->default('vi')->after('status');
            $table->string('preferred_theme', 10)->default('dark')->after('preferred_locale');
            $table->string('explanation_level', 20)->default('intermediate')->after('preferred_theme');
            $table->timestampTz('disclaimer_accepted_at')->nullable()->after('explanation_level');
            $table->softDeletesTz();

            $table->index(['role', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'status']);
            $table->dropColumn([
                'role',
                'status',
                'preferred_locale',
                'preferred_theme',
                'explanation_level',
                'disclaimer_accepted_at',
                'deleted_at',
            ]);
        });
    }
};
