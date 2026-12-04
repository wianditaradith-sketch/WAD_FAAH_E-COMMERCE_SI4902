<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token !== null && $token !== '') {
            $user = User::where('api_token', hash('sha256', $token))->first();

            if (! $user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Token API tidak valid atau sudah kedaluwarsa.',
                ], 401);
            }

            $request->setUserResolver(fn () => $user);

            return $next($request);
        }

        if ($request->user()) {
            return $next($request);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Unauthenticated. Sertakan header Authorization: Bearer <token>.',
        ], 401);
    }
}
