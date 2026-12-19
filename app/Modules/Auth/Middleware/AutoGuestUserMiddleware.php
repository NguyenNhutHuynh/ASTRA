<?php

namespace App\Modules\Auth\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Automatically establishes a seamless guest session for public web visitors
 * so every ASTRA feature works immediately without login or registration.
 */
class AutoGuestUserMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() && Schema::hasTable('users')) {
            $guest = User::firstOrCreate(
                ['email' => 'guest@astra.local'],
                [
                    'name' => 'Người dùng ASTRA',
                    'password' => Str::random(32),
                    'role' => 'USER',
                    'status' => 'ACTIVE',
                    'preferred_locale' => 'vi',
                    'preferred_theme' => 'dark',
                    'explanation_level' => 'standard',
                    'disclaimer_accepted_at' => now(),
                ]
            );

            Auth::login($guest, true);
        }

        return $next($request);
    }
}
