<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Where to send someone right after they sign in or sign up (email, Google, GitHub).
 * New people without a username go straight to "Set up your profile", and come back
 * to the page they were heading to (e.g. a Movie Night invite) once it's saved.
 */
class AfterLogin
{
    public static function redirect(Request $request): RedirectResponse
    {
        $home = route('movie.index', absolute: false);

        if (! $request->user()?->username) {
            return redirect()->route('welcome', ['next' => $request->session()->pull('url.intended', $home)]);
        }

        return redirect()->intended($home);
    }
}
