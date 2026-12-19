<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('readings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('reading_type', 24); // TAROT, HOROSCOPE, ASTROLOGY, NUMEROLOGY, TUVI
            $table->string('school', 64);
            $table->string('data_version', 24);
            $table->string('locale', 5)->default('vi');
            $table->json('input_snapshot_json');
            $table->json('computed_facts_json');
            $table->json('interpretation_json');
            $table->timestampsTz();

            $table->index(['user_id', 'reading_type', 'created_at']);
        });

        Schema::create('reading_citations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('reading_id')->constrained('readings')->cascadeOnDelete();
            $table->string('system_type', 24);
            $table->string('canonical_code', 64);
            $table->string('source_reference', 255);
            $table->string('data_version', 24);
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['reading_id', 'system_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_citations');
        Schema::dropIfExists('readings');
    }
};
