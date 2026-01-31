<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Facades\JWTFactory;

class AuthController extends Controller
{
    public function generateServiceToken(Request $request)
    {
        // Optional: get token from header for logging/debug
        $identityToken = $request->bearerToken();
        \Log::info('Generating service token, received identity token snippet', [
            'token_snippet' => substr($identityToken ?? '', 0, 40) . '...'
        ]);

        // Build JWT payload for service token
        $customClaims = [
            'sub'       => 'api-gateway',          // subject
            'service'   => 'timekeeping',      // your microservice name
            'issued_by' => 'api-gateway',
            'iat'       => now()->timestamp,       // issued at
            'exp'       => now()->addMinutes(10)->timestamp, // expires in 10 minutes
        ];

        try {
            $payload = JWTFactory::customClaims($customClaims)->make();
            $token = JWTAuth::encode($payload)->get();

            return response()->json([
                'token' => $token
            ]);
        } catch (\Exception $e) {
            \Log::error('Token generation failed', ['message' => $e->getMessage()]);
            return response()->json(['error' => 'Token generation failed'], 500);
        }
    }

    public function check(Request $request)
    {
        try {
            $payload = JWTAuth::parseToken()->getPayload();
            return response()->json(['valid' => true, 'payload' => $payload]);
        } catch (\Exception $e) {
            return response()->json(['valid' => false, 'error' => $e->getMessage()], 401);
        }
    }
}
