<?php

namespace App\Providers;

use App\Modules\AIOrchestrator\Contracts\LLMProviderPort;
use App\Modules\AIOrchestrator\Providers\GeminiLLMProvider;
use App\Modules\Billing\Adapters\SimulatedVNPayAdapter;
use App\Modules\Billing\Contracts\PaymentGatewayPort;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LLMProviderPort::class, GeminiLLMProvider::class);
        $this->app->bind(PaymentGatewayPort::class, SimulatedVNPayAdapter::class);
    }

    public function boot(): void
    {
        //
    }
}
