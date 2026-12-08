<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

/**
 * Standardized JSON response wrapper for all API endpoints.
 */
final class ApiResponse
{
    /**
     * Return a successful JSON response.
     *
     * @param  array<string, mixed>|null  $meta
     */
    public static function success(
        mixed $data = null,
        string $message = 'Request successful.',
        int $status = 200,
        ?array $meta = null,
    ): JsonResponse {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        $payload['errors'] = null;

        return response()->json($payload, $status);
    }

    /**
     * Return a 201 Created JSON response.
     */
    public static function created(
        mixed $data = null,
        string $message = 'Resource created successfully.',
    ): JsonResponse {
        return self::success($data, $message, 201);
    }

    /**
     * Return an error JSON response.
     */
    public static function error(
        string $message,
        int $status = 400,
        mixed $errors = null,
        mixed $data = null,
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => $data,
            'errors' => $errors,
        ], $status);
    }
}
