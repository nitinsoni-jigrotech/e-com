<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, CartService $cartService): RedirectResponse
    {
        $guestCartKey = $request->session()->pull('cart_token');
        $intended = $request->session()->pull('url.intended');

        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();

        if ($user && is_string($guestCartKey) && $guestCartKey !== '') {
            $cartService->mergeGuestCartIntoUser($guestCartKey, (int) $user->id);
        }

        $intendedPath = is_string($intended) ? (string) (parse_url($intended, PHP_URL_PATH) ?? '') : '';

        if ($user && $user->is_admin) {
            if (is_string($intended) && str_starts_with($intendedPath, '/admin')) {
                return redirect()->to($intended);
            }

            return redirect()->route('admin.dashboard');
        }

        if (is_string($intended) && $intended !== '' && ! str_starts_with($intendedPath, '/admin')) {
            return redirect()->to($intended);
        }

        return redirect()->route('account.index');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
