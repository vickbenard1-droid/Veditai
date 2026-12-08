<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        // 1. Must be authenticated and must be an Admin instance
        if (!$user || !($user instanceof Admin)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Access restricted to authorized Vedit administrators.'
            ], 403);
        }

        // 2. Check if admin account is active
        if (isset($user->status) && $user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Your administrator account is deactivated or suspended.'
            ], 403);
        }

        // 3. If specific roles are specified, verify permission
        if (!empty($roles)) {
            if (!$user->hasRole($roles)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Forbidden: Your administrative role (' . $user->role . ') does not have permission for this resource.'
                ], 403);
            }
        }

        return $next($request);
    }
}
