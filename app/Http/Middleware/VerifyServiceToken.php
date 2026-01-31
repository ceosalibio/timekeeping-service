<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;

class VerifyServiceToken
{
    public function handle(Request $request, Closure $next)
{
    try {
        // Decode/validate token
        $token = JWTAuth::parseToken();
        $payload = $token->getPayload();

        // 🪵 Log the entire payload for debugging
        \Log::info('JWT Payload', [
            'payload' => $payload->toArray(),
        ]);

        // Optional: check claims here
        if ($payload->get('service') !== 'timekeeping') {
            \Log::warning('Invalid service claim detected', [
                'expected' => 'timekeeping',
                'actual' => $payload->get('service'),
            ]);

            return response()->json(['error' => 'Invalid service claim'], 403);
        }
    } catch (\Exception $e) {
        \Log::error('Token validation failed', [
            'error' => $e->getMessage(),
        ]);

        return response()->json(['error' => 'Invalid or expired token'], 401);
    }

    return $next($request);
}
}
