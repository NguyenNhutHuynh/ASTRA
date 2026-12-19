<?php

namespace App\Modules\Auth\Middleware;

use App\Modules\Shared\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user) {
            return $request->expectsJson()
                ? ApiResponse::error('UNAUTHENTICATED', 'Authentication is required.', 401)
                : redirect()->route('login');
        }

        if (! $user->isActive()) {
            return $request->expectsJson()
                ? ApiResponse::error('ACCOUNT_INACTIVE', 'Your account is suspended or inactive.', 403)
                : abort(403, 'Account is suspended.');
        }

        if (! $user->hasPermission($permission)) {
            return $request->expectsJson()
                ? ApiResponse::error('FORBIDDEN', "Missing required permission: {$permission}", 403)
                : abort(403, 'Forbidden.');
        }

        return $next($request);
    }
}
