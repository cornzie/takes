<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Account settings are for real accounts; guest identities have no email or password to manage. */
class RejectGuests
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->is_guest) {
            return redirect()->route('swipe');
        }

        return $next($request);
    }
}
