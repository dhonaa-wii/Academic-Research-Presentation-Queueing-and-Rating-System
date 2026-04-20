<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePanelistAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->session()->has('panelist_id')) {
            return redirect()
                ->route('panelist.login')
                ->with('error', 'Please log in using your access code.');
        }

        return $next($request);
    }
}