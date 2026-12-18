<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class HanyaAdmin
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->role !== 'admin') {
            return redirect()->route('dashboard')->with('error', 'Fitur ini hanya untuk akun Admin.');
        }

        return $next($request);
    }
}
