<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Support\ImageTools;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        if ($request->hasFile('avatar')) {
            // Re-encode as a 512px square JPEG: upright, small, and without EXIF/GPS data
            // (avatars are public, so the original phone photo must never be stored as-is).
            try {
                $jpeg = ImageTools::jpeg(ImageTools::square(ImageTools::load($request->file('avatar')->getRealPath()), 512), 85);
            } catch (RuntimeException $e) {
                return Redirect::route('profile.edit')->withErrors(['avatar' => $e->getMessage()]);
            }
            $user->clearMediaCollection('avatar');
            $user->addMediaFromString($jpeg)->usingFileName('avatar-' . Str::random(8) . '.jpg')->toMediaCollection('avatar');
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
