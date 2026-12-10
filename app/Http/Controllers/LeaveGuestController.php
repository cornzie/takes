<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Lets a guest step out of their guest identity to log in or sign up with a real account. */
class LeaveGuestController
{
    public function __invoke(Request $request): RedirectResponse
    {
        if ($request->user()?->is_guest) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login');
    }
}
