<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // RBAC tables (Database-driven, no hardcoded business rules)
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 24)->unique(); // USER, READER, SME_REVIEWER, SUPER_ADMIN
            $table->json('name_i18n');
            $table->json('description_i18n')->nullable();
            $table->timestampsTz();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('module', 32);
            $table->json('description_i18n')->nullable();
            $table->timestampsTz();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        // Unified Birth Profile (BR-03 birth_time_unknown + encrypted PII)
        Schema::create('birth_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->text('full_name_enc');
            $table->string('normalized_name', 255);
            $table->date('birth_date');
            $table->time('birth_time')->nullable();
            $table->boolean('birth_time_unknown')->default(false);
            $table->string('birth_place_label', 255);
            $table->decimal('birth_lat', 9, 6)->default(10.823099);
            $table->decimal('birth_lng', 9, 6)->default(106.629664);
            $table->string('birth_timezone', 64)->default('Asia/Ho_Chi_Minh');
            $table->string('gender', 16)->default('other');
            $table->json('cached_pillars_json')->nullable();
            $table->timestampsTz();
        });

        // Reflection Journal Entries
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 160);
            $table->text('note_enc');
            $table->string('mood_tag', 32)->nullable();
            $table->string('system_tag', 24)->nullable(); // TAROT, HOROSCOPE, ASTROLOGY, NUMEROLOGY, TUVI, UNIFIED
            $table->timestampsTz();

            $table->index(['user_id', 'created_at']);
        });

        // User Activity History
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('category', 32); // AUTH, PROFILE, JOURNAL, READING, ADMIN
            $table->string('action', 64);
            $table->json('summary_i18n');
            $table->json('metadata_json')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['user_id', 'category', 'created_at']);
        });

        // Immutable Admin / Security Audit Logs
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 64);
            $table->string('target_type', 64);
            $table->string('target_id', 64);
            $table->json('metadata_json')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['action', 'created_at']);
        });

        // Knowledge Base & SME Approval Workflow Foundation (Stage 4 Schema)
        Schema::create('kb_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('canonical_code', 64)->unique();
            $table->string('system_type', 24); // TAROT, HOROSCOPE, ASTROLOGY, NUMEROLOGY, TUVI
            $table->string('school', 64);
            $table->uuid('published_version_id')->nullable();
            $table->timestampsTz();

            $table->index(['system_type', 'canonical_code']);
        });

        Schema::create('kb_entry_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kb_entry_id')->constrained('kb_entries')->cascadeOnDelete();
            $table->unsignedInteger('version_number')->default(1);
            $table->string('status', 20)->default('DRAFT'); // DRAFT, IN_REVIEW, PUBLISHED, ARCHIVED
            $table->json('title_i18n');
            $table->json('summary_i18n');
            $table->json('content_i18n');
            $table->foreignId('author_id')->constrained('users');
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->timestampsTz();

            $table->unique(['kb_entry_id', 'version_number']);
            $table->index(['kb_entry_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kb_entry_versions');
        Schema::dropIfExists('kb_entries');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('birth_profiles');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
