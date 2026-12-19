<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // PART A: AI Companion & Usage Logs
        Schema::create('ai_conversations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('reading_id')->nullable()->constrained('readings')->nullOnDelete();
            $table->string('title', 160);
            $table->string('locale', 5)->default('vi');
            $table->timestampsTz();

            $table->index(['user_id', 'updated_at']);
        });

        Schema::create('ai_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->string('sender_role', 16); // USER, AI, GUARDRAIL
            $table->text('content_enc');
            $table->json('citations_json')->nullable();
            $table->json('meta_json')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['conversation_id', 'created_at']);
        });

        Schema::create('ai_usage_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('feature', 24); // COMPANION, UNIFIED
            $table->string('provider', 32);
            $table->string('model_name', 64);
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('latency_ms')->default(0);
            $table->string('status', 24); // COMPLETED, FALLBACK, GUARDRAIL_BLOCKED, ERROR
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['user_id', 'feature', 'created_at']);
        });

        // PART C: Reader Marketplace, Booking, Context Handoff, Chat & Reviews
        Schema::create('reader_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('display_name', 120);
            $table->json('bio_i18n');
            $table->json('specialties_json'); // ["TAROT","TUVI",...]
            $table->json('languages_json');   // ["vi","en"]
            $table->unsignedSmallInteger('years_experience')->default(1);
            $table->string('verification_status', 20)->default('PENDING'); // PENDING, APPROVED, SUSPENDED
            $table->timestampTz('ethics_signed_at')->nullable();
            $table->decimal('rating_avg', 3, 2)->default(5.00);
            $table->unsignedInteger('review_count')->default(0);
            $table->decimal('commission_rate', 4, 2)->default(0.20); // 15% - 25%
            $table->timestampsTz();

            $table->index(['verification_status', 'rating_avg']);
        });

        Schema::create('reader_services', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('reader_id')->constrained('reader_profiles')->cascadeOnDelete();
            $table->json('title_i18n');
            $table->string('session_mode', 24); // IN_APP_CHAT, ASYNC_REPORT, EXTERNAL_MEETING, VOICE_CALL
            $table->unsignedSmallInteger('duration_minutes')->default(45);
            $table->unsignedBigInteger('price_amount')->default(0); // 0 = Free initially per ASM-2.2
            $table->string('currency', 3)->default('VND');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        Schema::create('reader_availability', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('reader_id')->constrained('reader_profiles')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0 (Sun) .. 6 (Sat)
            $table->time('start_time');
            $table->time('end_time');
            $table->string('timezone', 64)->default('Asia/Ho_Chi_Minh');
            $table->timestampsTz();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('reader_id')->constrained('reader_profiles')->cascadeOnDelete();
            $table->foreignUuid('service_id')->constrained('reader_services')->cascadeOnDelete();
            $table->timestampTz('scheduled_start');
            $table->timestampTz('scheduled_end');
            $table->string('session_mode', 24);
            $table->string('meeting_url', 255)->nullable();
            $table->string('status', 24)->default('CONFIRMED'); // PENDING_PAYMENT, CONFIRMED, IN_PROGRESS, COMPLETED, CANCELLED
            $table->unsignedBigInteger('price_amount')->default(0);
            $table->string('currency', 3)->default('VND');
            $table->boolean('is_free_tier')->default(true);
            $table->text('user_question_enc')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampsTz();

            $table->index(['reader_id', 'scheduled_start', 'status']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('booking_context_grants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('reader_id')->constrained('reader_profiles')->cascadeOnDelete();
            $table->foreignUuid('reading_id')->nullable()->constrained('readings')->nullOnDelete();
            $table->boolean('include_birth_summary')->default(false);
            $table->json('snapshot_payload_json');
            $table->timestampTz('consented_at');
            $table->timestampTz('expires_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('booking_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('sender_user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body_enc');
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['booking_id', 'created_at']);
        });

        Schema::create('booking_reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('reader_id')->constrained('reader_profiles')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1..5
            $table->text('comment')->nullable();
            $table->timestampsTz();
        });

        // Billing, Idempotent Webhooks, Escrow & Payouts
        Schema::create('payment_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('order_type', 24); // BOOKING, SUBSCRIPTION, CREDIT_PACK
            $table->string('reference_id', 64);
            $table->string('idempotency_key', 128)->unique();
            $table->string('provider', 24); // VNPAY, MOMO, VIETQR, STRIPE
            $table->string('provider_tx_id', 128)->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('VND');
            $table->string('status', 20)->default('PENDING'); // PENDING, PAID, FAILED, REFUNDED
            $table->timestampTz('paid_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('provider', 24);
            $table->string('provider_event_id', 128);
            $table->json('payload_json');
            $table->timestampTz('processed_at')->useCurrent();

            $table->unique(['provider', 'provider_event_id']);
        });

        Schema::create('escrow_ledger', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->foreignUuid('payment_order_id')->nullable()->constrained('payment_orders')->nullOnDelete();
            $table->unsignedBigInteger('gross_amount');
            $table->decimal('commission_rate', 4, 2)->default(0.20);
            $table->unsignedBigInteger('platform_fee');
            $table->unsignedBigInteger('reader_net_amount');
            $table->string('status', 20)->default('HELD'); // HELD, RELEASED, REFUNDED
            $table->timestampTz('released_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('payout_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('reader_id')->constrained('reader_profiles')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->text('bank_info_enc');
            $table->string('status', 20)->default('PENDING'); // PENDING, APPROVED, PAID, REJECTED
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payout_requests');
        Schema::dropIfExists('escrow_ledger');
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('payment_orders');
        Schema::dropIfExists('booking_reviews');
        Schema::dropIfExists('booking_messages');
        Schema::dropIfExists('booking_context_grants');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('reader_availability');
        Schema::dropIfExists('reader_services');
        Schema::dropIfExists('reader_profiles');
        Schema::dropIfExists('ai_usage_logs');
        Schema::dropIfExists('ai_messages');
        Schema::dropIfExists('ai_conversations');
    }
};
