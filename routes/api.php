<?php

use App\Modules\ActivityHistory\Controllers\ActivityApiController;
use App\Modules\Admin\Controllers\AdminApiController;
use App\Modules\AIOrchestrator\Controllers\AiCompanionApiController;
use App\Modules\Auth\Controllers\AuthApiController;
use App\Modules\Billing\Controllers\PaymentWebhookController;
use App\Modules\Dashboard\Controllers\DashboardApiController;
use App\Modules\Divination\Astrology\Controllers\AstrologyApiController;
use App\Modules\Divination\Esoteric\Controllers\EsotericApiController;
use App\Modules\Divination\Horoscope\Controllers\HoroscopeApiController;
use App\Modules\Divination\Numerology\Controllers\NumerologyApiController;
use App\Modules\Divination\Shared\Controllers\ReadingsHistoryController;
use App\Modules\Divination\Tarot\Controllers\TarotApiController;
use App\Modules\Divination\TuVi\Controllers\TuViApiController;
use App\Modules\Marketplace\Controllers\BookingApiController;
use App\Modules\Marketplace\Controllers\MarketplaceApiController;
use App\Modules\Marketplace\Controllers\ReaderDashboardApiController;
use App\Modules\Profile\Controllers\JournalApiController;
use App\Modules\Profile\Controllers\ProfileApiController;
use App\Modules\Shared\Support\ApiResponse;
use App\Modules\UnifiedReading\Controllers\UnifiedReadingApiController;
use Illuminate\Support\Facades\Route;

// Public health & platform metadata
Route::get('/health', fn () => ApiResponse::success([
    'service' => 'ASTRA Modular Monolith API',
    'version' => '1.0.0-mvp',
    'features' => config('astra.features'),
]));

// Public Divination Reference & Guest Horoscope Endpoints (Stage 6)
Route::prefix('divination')->middleware('throttle:60,1')->group(function (): void {
    Route::get('/tarot/deck', [TarotApiController::class, 'deck']);
    Route::get('/zodiac/signs', [HoroscopeApiController::class, 'signs']);
    Route::get('/horoscope', [HoroscopeApiController::class, 'horoscope']);
    Route::get('/zodiac/compatibility', [HoroscopeApiController::class, 'compatibility']);
});

// Public Reader Marketplace Directory & Payment Webhooks (Stage 7)
Route::prefix('readers')->middleware('throttle:60,1')->group(function (): void {
    Route::get('/', [MarketplaceApiController::class, 'index']);
    Route::get('/{readerProfile}', [MarketplaceApiController::class, 'show']);
});
Route::post('/payments/webhooks/{provider}', [PaymentWebhookController::class, 'handle'])
    ->middleware('throttle:60,1');

// Authentication (rate-limited to prevent brute-force)
Route::prefix('auth')->middleware('throttle:20,1')->group(function (): void {
    Route::post('/register', [AuthApiController::class, 'register']);
    Route::post('/login', [AuthApiController::class, 'login']);
    Route::post('/forgot-password', [AuthApiController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthApiController::class, 'resetPassword']);
});

// Authenticated User Endpoints (Sanctum SPA Session + Bearer Token)
Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function (): void {
    Route::post('/auth/logout', [AuthApiController::class, 'logout']);
    Route::get('/auth/me', [AuthApiController::class, 'me']);

    // Dashboard
    Route::get('/dashboard', [DashboardApiController::class, 'index'])
        ->middleware('permission:dashboard.view');

    // Unified Birth Profile & Preferences
    Route::prefix('profile')->middleware('permission:profile.manage')->group(function (): void {
        Route::get('/birth', [ProfileApiController::class, 'showBirthProfile']);
        Route::put('/birth', [ProfileApiController::class, 'upsertBirthProfile']);
        Route::patch('/preferences', [ProfileApiController::class, 'updatePreferences']);
    });

    // Reflection Journal (Anti-IDOR enforced)
    Route::prefix('journal')->middleware('permission:profile.manage')->group(function (): void {
        Route::get('/', [JournalApiController::class, 'index']);
        Route::post('/', [JournalApiController::class, 'store']);
        Route::patch('/{journalEntry}', [JournalApiController::class, 'update']);
        Route::delete('/{journalEntry}', [JournalApiController::class, 'destroy']);
    });

    // User Activity History
    Route::get('/activity', [ActivityApiController::class, 'index'])
        ->middleware('permission:activity.view');

    // Stage 6: 5 Independent Divination Systems (No Unified Reading in Stage 6)
    Route::prefix('divination')->group(function (): void {
        Route::post('/tarot/draw', [TarotApiController::class, 'draw']);
        Route::get('/tarot/history', [TarotApiController::class, 'history']);

        Route::post('/astrology/natal-chart', [AstrologyApiController::class, 'natalChart']);
        Route::get('/astrology/transits', [AstrologyApiController::class, 'transits']);

        Route::post('/numerology/calculate', [NumerologyApiController::class, 'calculate']);

        Route::post('/tuvi/chart', [TuViApiController::class, 'chart']);

        Route::post('/esoteric/iching', [EsotericApiController::class, 'castIChing']);
        Route::post('/esoteric/five-elements', [EsotericApiController::class, 'analyzeFiveElements']);

        Route::get('/readings', [ReadingsHistoryController::class, 'index']);
        Route::get('/readings/{reading}', [ReadingsHistoryController::class, 'show']);
    });

    // Stage 7 Part A: AI Companion (RAG + Guardrails + Conversation History)
    Route::prefix('ai')->middleware('throttle:30,1')->group(function (): void {
        Route::get('/conversations', [AiCompanionApiController::class, 'listConversations']);
        Route::post('/conversations', [AiCompanionApiController::class, 'createConversation']);
        Route::get('/conversations/{conversation}', [AiCompanionApiController::class, 'showConversation']);
        Route::post('/conversations/{conversation}/messages', [AiCompanionApiController::class, 'sendMessage']);
    });

    // Stage 7 Part B: Unified Reading (Multi-System Synthesis)
    Route::prefix('unified')->middleware('throttle:20,1')->group(function (): void {
        Route::post('/readings', [UnifiedReadingApiController::class, 'generate']);
        Route::get('/readings', [UnifiedReadingApiController::class, 'index']);
        Route::get('/readings/{reading}', [UnifiedReadingApiController::class, 'show']);
    });

    // Stage 7 Part C: Bookings, Context Handoff, In-app Chat, Reviews & Reader Dashboard
    Route::prefix('bookings')->group(function (): void {
        Route::get('/', [BookingApiController::class, 'index']);
        Route::post('/', [BookingApiController::class, 'store']);
        Route::patch('/{booking}/cancel', [BookingApiController::class, 'cancel']);
        Route::get('/{booking}/context', [BookingApiController::class, 'sharedContext']);
        Route::get('/{booking}/messages', [BookingApiController::class, 'messages']);
        Route::post('/{booking}/messages', [BookingApiController::class, 'sendMessage']);
        Route::post('/{booking}/complete', [BookingApiController::class, 'complete']);
        Route::post('/{booking}/review', [BookingApiController::class, 'review']);
    });

    Route::prefix('reader')->group(function (): void {
        Route::get('/dashboard', [ReaderDashboardApiController::class, 'dashboard']);
        Route::put('/availability', [ReaderDashboardApiController::class, 'updateAvailability']);
        Route::post('/payouts', [ReaderDashboardApiController::class, 'requestPayout']);
    });

    // Admin & SME Operations
    Route::prefix('admin')->middleware('permission:admin.access')->group(function (): void {
        Route::get('/overview', [AdminApiController::class, 'overview']);

        Route::get('/users', [AdminApiController::class, 'users'])
            ->middleware('permission:admin.users.manage');
        Route::patch('/users/{user}', [AdminApiController::class, 'updateUser'])
            ->middleware('permission:admin.users.manage');

        Route::get('/kb', [AdminApiController::class, 'knowledgeEntries'])
            ->middleware('permission:admin.kb.manage');
        Route::post('/kb/{version}/approve', [AdminApiController::class, 'approveKnowledgeVersion'])
            ->middleware('permission:admin.kb.manage');

        Route::get('/audit-logs', [AdminApiController::class, 'auditLogs'])
            ->middleware('permission:admin.audit.view');
    });
});
