<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $storedToken = $token ? ApiToken::findValid($token) : null;

        $isAdminAccount = $storedToken?->user
            ? Admin::query()->where('email', $storedToken->user->email)->exists()
            : false;

        if (! $storedToken || ! $storedToken->user || ! $storedToken->user->is_active || $storedToken->user->is_admin || $isAdminAccount) {
            return response()->json(['message' => 'Please sign in to continue.'], 401);
        }

        $request->attributes->set('api_token', $storedToken);
        $request->setUserResolver(fn () => $storedToken->user);

        return $next($request);
    }
}
