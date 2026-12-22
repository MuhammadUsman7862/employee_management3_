<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->authenticatedRedirect(Auth::user());
        }

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['email'] = mb_strtolower(trim($credentials['email']));

        if (! Auth::attempt($credentials)) {
            return back()
                ->withErrors(['email' => 'The provided credentials do not match our records.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = $request->user();

        if (! $user instanceof User || ! $this->canAccessAccount($user)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->with('error', 'Your account does not have active portal access.');
        }

        $response = $user->isAdmin()
            ? redirect()->intended(route('employees.index'))
            : to_route('portal.index');

        return $response->with('success', 'Signed in successfully.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('success', 'You have been signed out.');
    }

    private function canAccessAccount(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isEmployee() && (bool) $user->employee?->is_active;
    }

    private function authenticatedRedirect(?User $user): RedirectResponse
    {
        abort_unless($user instanceof User, 403);

        return to_route($user->isAdmin() ? 'employees.index' : 'portal.index');
    }
}
