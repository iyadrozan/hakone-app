<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureIsRenter
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect('/login');
        }

        if ($user->hasBlockedOwnerRequest()) {
            return redirect()->route('owner-request.status');
        }

        if (! $user->isRenter()) {
            return redirect('/owner/dashboard')->with('error', 'Akses tidak diizinkan');
        }

        return $next($request);
    }
}
