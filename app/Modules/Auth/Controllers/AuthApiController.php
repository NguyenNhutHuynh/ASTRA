<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\ActivityHistory\Services\ActivityLogger;
use App\Modules\Shared\Support\ApiResponse;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Laravel\Sanctum\PersonalAccessToken;

class AuthApiController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
            'preferred_locale' => ['sometimes', 'in:vi,en'],
            'preferred_theme' => ['sometimes', 'in:dark,light'],
            'disclaimer_accepted' => ['required', 'accepted'],
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => 'USER',
            'status' => 'ACTIVE',
            'preferred_locale' => $validated['preferred_locale'] ?? 'vi',
            'preferred_theme' => $validated['preferred_theme'] ?? 'dark',
            'explanation_level' => 'intermediate',
            'disclaimer_accepted_at' => now(),
        ]);

        $this->activityLogger->record(
            $user,
            'AUTH',
            'USER_REGISTERED',
            [
                'vi' => 'Đăng ký tài khoản ASTRA thành công',
                'en' => 'Registered a new ASTRA account',
            ],
            [],
            $request
        );

        Auth::login($user);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }
        $token = $user->createToken('astra-web')->plainTextToken;

        return ApiResponse::success([
            'user' => $this->serializeUser($user),
            'token' => $token,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($validated['email']));
        /** @var User|null $user */
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return ApiResponse::error(
                'INVALID_CREDENTIALS',
                'Email hoặc mật khẩu không chính xác.',
                401
            );
        }

        if (! $user->isActive()) {
            return ApiResponse::error(
                'ACCOUNT_INACTIVE',
                'Tài khoản của bạn đang bị tạm khóa hoặc chưa kích hoạt.',
                403
            );
        }

        Auth::login($user);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }
        $token = $user->createToken('astra-web')->plainTextToken;

        $this->activityLogger->record(
            $user,
            'AUTH',
            'USER_LOGGED_IN',
            [
                'vi' => 'Đăng nhập hệ thống thành công',
                'en' => 'Signed in to ASTRA',
            ],
            [],
            $request
        );

        return ApiResponse::success([
            'user' => $this->serializeUser($user),
            'token' => $token,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user) {
            $this->activityLogger->record(
                $user,
                'AUTH',
                'USER_LOGGED_OUT',
                [
                    'vi' => 'Đăng xuất khỏi hệ thống',
                    'en' => 'Signed out of ASTRA',
                ],
                [],
                $request
            );

            $currentToken = $user->currentAccessToken();
            if ($currentToken instanceof PersonalAccessToken) {
                $currentToken->delete();
            } elseif ($bearer = $request->bearerToken()) {
                $pat = PersonalAccessToken::findToken($bearer);
                if ($pat && $pat->tokenable_id === $user->id) {
                    $pat->delete();
                }
            }
        }

        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return ApiResponse::success(['logged_out' => true]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if ($user && $user->isActive()) {
            $token = Password::broker()->createToken($user);

            // Log dev/staging reset URL safely to application log (never returned in prod response)
            Log::info('ASTRA password reset token generated', [
                'user_id' => $user->id,
                'reset_url' => app()->environment('local', 'testing')
                    ? url("/reset-password/{$token}?email=".urlencode($user->email))
                    : '[REDACTED]',
            ]);

            $this->activityLogger->record(
                $user,
                'AUTH',
                'PASSWORD_RESET_REQUESTED',
                [
                    'vi' => 'Yêu cầu đặt lại mật khẩu',
                    'en' => 'Requested a password reset',
                ],
                [],
                $request
            );
        }

        // Non-enumerating response for security
        return ApiResponse::success([
            'message' => 'Nếu email tồn tại trong hệ thống, hướng dẫn đặt lại mật khẩu đã được gửi.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $status = Password::broker()->reset(
            [
                'email' => strtolower(trim($validated['email'])),
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $user, string $password) use ($request): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                // Revoke all existing API tokens after password reset
                $user->tokens()->delete();

                event(new PasswordReset($user));

                $this->activityLogger->record(
                    $user,
                    'AUTH',
                    'PASSWORD_RESET_COMPLETED',
                    [
                        'vi' => 'Đặt lại mật khẩu thành công',
                        'en' => 'Completed password reset',
                    ],
                    [],
                    $request
                );
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return ApiResponse::error(
                'INVALID_RESET_TOKEN',
                'Mã đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.',
                422
            );
        }

        return ApiResponse::success(['password_reset' => true]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->load('birthProfile');

        return ApiResponse::success([
            'user' => $this->serializeUser($user),
        ]);
    }

    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
            'preferred_locale' => $user->preferred_locale,
            'preferred_theme' => $user->preferred_theme,
            'explanation_level' => $user->explanation_level,
            'permissions' => $user->permissionCodes(),
            'has_birth_profile' => $user->birthProfile()->exists(),
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }
}
