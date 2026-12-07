<?php

namespace App\Http\Controllers;

use App\Http\Requests\PasswordUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit');
    }

    public function updatePassword(PasswordUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->password = $request->validated('password'); // di-hash otomatis (cast 'hashed')
        $user->save();

        // Keluarkan sesi lain yang mungkin memakai password lama.
        Auth::logoutOtherDevices($request->validated('password'));
        $request->session()->regenerate();

        return redirect()->route('profile.edit')->with('success', 'Password berhasil diubah.');
    }
}
