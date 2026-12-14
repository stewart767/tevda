<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        if (!$user->is_active) {
            auth()->logout();
            return redirect()->route('login')->with('error', 'Your account has been deactivated.');
        }

        $allowed = false;
        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                $allowed = true;
                break;
            }
        }

        if (!$allowed) {
            abort(403, 'Permission denied. Required privilege: ' . implode(' or ', $permissions));
        }

        return $next($request);
    }
}
