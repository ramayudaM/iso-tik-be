<?php

namespace App\Http\Middleware;

use App\Models\Auth\SessionToken;
use App\Support\Api\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $request->bearerToken();

        if (! $plainToken) {
            return ApiResponse::unauthenticated('Unauthorized');
        }

        $sessionToken = SessionToken::query()
            ->with('user.roles')
            ->active()
            ->where('token_type', 'access')
            ->where(function ($query) use ($plainToken) {
                $query->where('token_hash', hash('sha256', $plainToken))
                    ->orWhere('token_hash', $plainToken);
            })
            ->first();

        if (! $sessionToken || ! $sessionToken->user || $sessionToken->user->status !== 'active') {
            return ApiResponse::unauthenticated('Unauthorized');
        }

        Auth::setUser($sessionToken->user);

        return $next($request);
    }
}
