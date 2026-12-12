<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->role === UserRole::PlatformAdmin) {
            if ($request->expectsJson()) {
                abort(403, 'Platform administrators cannot place customer orders.');
            }

            return redirect()
                ->route('admin.orders')
                ->with('error', 'Admins manage the platform — ordering is for customers.');
        }

        return $next($request);
    }
}
