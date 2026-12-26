<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class MekanikOnly
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()?->isMekanik()) {
            return response()->json(['message' => 'Akses khusus mekanik.'], 403);
        }

        return $next($request);
    }
}
