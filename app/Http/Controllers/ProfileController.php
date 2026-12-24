<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'email']));
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        if ($request->has('username')) {
            $user->username = $request->filled('username') ? strtolower($request->validated('username')) : null;
        }
        if ($request->filled('password')) {
            $user->password = $request->validated('password');
            $user->setRememberToken(null);
            $request->session()->regenerate();
        }
        $user->save();

        return to_route('profile.edit')->with('status', 'Profil berhasil diperbarui.');
    }
}
