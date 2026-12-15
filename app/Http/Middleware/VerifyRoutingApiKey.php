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
            return $next($request);
        }

        $provided = (string) ($request->header('X-API-Key') ?: $request->bearerToken() ?: '');
        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['error' => 'Unauthorized: invalid or missing API key.'], 401);
        }

        return $next($request);
    }
}
