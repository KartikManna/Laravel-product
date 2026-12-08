<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies the X-APP-KEY request header against the configured API application key.
 */
class EnsureValidAppKey
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $providedKey = $request->header('X-APP-KEY');
        $expectedKey = (string) config('services.api.app_key', '');

        if (! is_string($providedKey) || $expectedKey === '' || ! hash_equals($expectedKey, $providedKey)) {
            return ApiResponse::error(
                message: 'Unauthorized. Invalid or missing X-APP-KEY header.',
                status: 401,
                errors: [
                    'x_app_key' => ['A valid X-APP-KEY header is required.'],
                ],
            );
        }

        return $next($request);
    }
}
