<?php

namespace App\Http\Middleware;

use App\Models\AdminApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAdminToken
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $plainTextToken = $request->bearerToken();
        $storedToken = $plainTextToken ? AdminApiToken::findValid($plainTextToken) : null;

        if (! $storedToken || ! $storedToken->admin || ! $storedToken->admin->is_active || $storedToken->admin->role !== 'admin') {
            return response()->json(['message' => 'Please sign in to continue.'], 401);
        }

        $request->attributes->set('admin_api_token', $storedToken);
        $request->setUserResolver(fn () => $storedToken->admin);

        return $next($request);
    }
}
