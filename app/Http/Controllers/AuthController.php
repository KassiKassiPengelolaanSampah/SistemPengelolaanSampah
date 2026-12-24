<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse|JsonResponse
    {
        $login = $request->validated('email');
        $credentials = match (true) {
            str_contains($login, '@') => ['email' => $login, 'role' => User::PORTAL_ROLES],
            preg_match('/^[a-z]/i', $login) === 1 => ['username' => strtolower($login), 'role' => 'kelurahan'],
            default => ['no_hp' => User::normalizePhone($login), 'role' => 'masyarakat'],
        };
        if (! Auth::attempt($credentials + ['password' => $request->validated('password')])) {
            throw ValidationException::withMessages(['email' => 'Identitas atau kata sandi tidak sesuai.']);
        }
        $request->session()->regenerate();

        if ($request->is('api/*')) {
            return response()->json($request->user()->only(['id', 'name', 'role', 'bank_sampah_id']));
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse|Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->is('api/*') ? response()->noContent() : to_route('login');
    }
}
