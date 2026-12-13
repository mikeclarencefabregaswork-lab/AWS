<?php

namespace App\Http\Controllers;

use App\SsoSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function __construct(private SsoSession $sessions) {}

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }

        $this->sessions->revoke($request);
        $request->session()->forget('aws_sso_session');
        $request->session()->regenerate();

        return redirect()->intended(route('applications.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->sessions->revoke($request);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
