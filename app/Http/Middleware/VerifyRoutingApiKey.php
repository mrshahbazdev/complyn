<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyRoutingApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.routing_api.key', '');
        if ($expected === '') {
            if (app()->environment(['local', 'testing'])) {
                return $next($request);
            }

            return response()->json(['error' => 'Unauthorized: ROUTING_API_KEY is not configured.'], 401);
        }

        $provided = (string) ($request->header('X-API-Key') ?: $request->bearerToken() ?: '');
        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['error' => 'Unauthorized: invalid or missing API key.'], 401);
        }

        return $next($request);
    }
}
