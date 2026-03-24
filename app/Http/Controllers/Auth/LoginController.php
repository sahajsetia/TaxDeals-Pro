<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();
            if ($user->hasAnyRole(['Admin', 'Staff', 'Preparer', 'Reviewer'])) {
                return redirect()->intended(route('staff.dashboard'));
            } elseif ($user->hasRole('Client')) {
                return redirect()->intended(route('portal.dashboard'));
            } elseif ($user->hasRole('Editor')) {
                return redirect()->intended(route('dashboard'));
            } else {
                return redirect()->intended(route('home'));
            }
        }

        throw ValidationException::withMessages([
            'email' => __('auth.failed'),
        ]);
    }
} 