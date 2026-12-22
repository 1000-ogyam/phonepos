<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        $needed = array_values(array_filter(explode('|', $permission)));

        abort_unless($user && $user->hasAnyPermission(...$needed), 403);

        return $next($request);
    }
}
