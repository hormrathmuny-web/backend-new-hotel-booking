<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $guard = $role === 'property_owner' ? 'property_owner' : 'admin';
        $principal = Auth::guard($guard)->user();
        if (! $principal || ! $principal->is_active || $principal->role !== $role) {
            Auth::guard($guard)->logout();

            return redirect()->route($role === 'property_owner' ? 'property-owner.login' : 'admin.login');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');

        return $response;
    }
}
