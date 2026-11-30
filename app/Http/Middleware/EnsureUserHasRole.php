<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('messages.unauthenticated')], 401);
            }
            return redirect()->route('login')->with('error', __('messages.unauthenticated'));
        }

        $userRole = strtoupper($user->role);
        $allowedRoles = array_map('strtoupper', $roles);

        if (!in_array($userRole, $allowedRoles)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('messages.forbidden')], 403);
            }
            abort(403, __('messages.forbidden'));
        }

        return $next($request);
    }
}
