<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class UserMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && !$request->user()->isAdmin()) {
            return $next($request);
        }

        abort(403, 'Unauthorized - Users only');
    }
}
