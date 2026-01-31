<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiKeyMiddleware
{
   public function handle(Request $request, Closure $next)
    {
        $key = $request->bearerToken();

        \Log::info('API Key Check', [
            'x-api-key' => $request->header('x-api-key'),
            'authorization' => $request->header('Authorization'),
            'bearer' => $request->bearerToken(),
            'expected' => config('app.api_key'),
            'matches' => $request->bearerToken() === config('app.api_key')
        ]);
        \Log::info('🔑 API Key Provided: ' . ($key ?? 'null'));

        if ($key !== config('app.api_key')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }
        \Log::info('✅ Passed API key check, proceeding to controller');
        return $next($request);
    }

}