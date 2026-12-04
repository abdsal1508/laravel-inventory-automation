<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.api_token');
        if ($expected === '' || !hash_equals($expected, (string) $request->bearerToken())) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }
        return $next($request);
    }
}
