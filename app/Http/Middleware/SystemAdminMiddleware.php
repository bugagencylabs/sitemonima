<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to restrict access to system administrators only.
 * 
 * This middleware checks if the authenticated user has the 'is_system_admin' flag
 * set to true. Only system admins can access billing management and other
 * administrative functions.
 */
class SystemAdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'Authentication required'
            ], 401);
        }

        $user = Auth::user();

        // Check if user is a system admin
        if (!$user->is_system_admin) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'System administrator access required'
            ], 403);
        }

        return $next($request);
    }
}
