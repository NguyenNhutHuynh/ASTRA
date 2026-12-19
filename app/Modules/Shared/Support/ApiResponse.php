<?php

namespace App\Modules\Shared\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ApiResponse
{
    public static function success(mixed $data = null, int $status = 200, array $extraMeta = []): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => array_merge(self::baseMeta(), $extraMeta),
        ], $status);
    }

    public static function error(string $code, string $message, int $status = 400, array $details = []): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => $details,
            ],
            'meta' => self::baseMeta(),
        ], $status);
    }

    private static function baseMeta(): array
    {
        /** @var Request|null $request */
        $request = app()->bound('request') ? request() : null;

        return [
            'requestId' => $request?->attributes->get('request_id'),
            'locale' => app()->getLocale(),
        ];
    }
}
