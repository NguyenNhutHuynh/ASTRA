<?php

namespace App\Modules\Shared\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RequestIdMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $request->header('X-Request-Id') ?: (string) Str::uuid();
        $request->attributes->set('request_id', $requestId);

        // Set locale from user preference, header, session, or default
        $locale = $request->header('Accept-Language')
            ?: ($request->user()?->preferred_locale)
            ?: session('astra_locale')
            ?: config('astra.default_locale', 'vi');
        $locale = in_array(substr(strtolower($locale), 0, 2), config('astra.supported_locales', ['vi', 'en']), true)
            ? substr(strtolower($locale), 0, 2)
            : 'vi';
        app()->setLocale($locale);

        // Structured logging context without PII
        Log::withContext([
            'request_id' => $requestId,
            'locale' => $locale,
            'method' => $request->method(),
            'path' => $request->path(),
            'user_id' => $request->user()?->id,
        ]);

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }
}
