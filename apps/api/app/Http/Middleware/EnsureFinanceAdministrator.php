<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFinanceAdministrator
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowed = $request->user()?->roles()->whereIn('slug', ['super-administrator', 'management', 'administrator'])->exists();
        abort_unless($allowed, 403, 'Owner or administrator access is required.');

        return $next($request);
    }
}
