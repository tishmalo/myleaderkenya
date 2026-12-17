<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accounts whose password an administrator chose must replace it before
 * using anything else. An administrator using "login as" is not blocked.
 */
class EnsurePasswordIsChanged
{
    private const ALLOWED_ROUTES = [
        'account.password.force.edit',
        'account.password.force.update',
        'logout',
        'impersonation.stop',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user
            || ! $user->must_change_password
            || $request->routeIs(...self::ALLOWED_ROUTES)
            || ($request->hasSession() && $request->session()->has('impersonator_admin_id'))) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Change your password before continuing.'], 403);
        }

        return redirect()->route('account.password.force.edit');
    }
}
