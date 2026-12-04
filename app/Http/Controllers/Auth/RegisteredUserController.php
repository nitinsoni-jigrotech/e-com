<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request, CartService $cartService): RedirectResponse
    {
        if ($request->filled('gst_number')) {
            $request->merge(['gst_number' => strtoupper(trim((string) $request->input('gst_number')))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:/^[0-9+\-\s]{10,20}$/'],
            'shop_name' => ['required', 'string', 'max:160'],
            'gst_number' => ['nullable', 'regex:/^[0-9A-Z]{15}$/'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'phone.regex' => 'Please enter a valid 10 to 20 digit phone number.',
            'gst_number.regex' => 'GST number must be a valid 15-character alphanumeric GSTIN.',
        ]);

        $guestCartKey = $request->session()->pull('cart_token');

        $user = User::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'shop_name' => $validated['shop_name'],
            'gst_number' => $validated['gst_number'] ?? null,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        if (is_string($guestCartKey) && $guestCartKey !== '') {
            $cartService->mergeGuestCartIntoUser($guestCartKey, (int) $user->id);
        }

        return redirect()->route('account.index');
    }
}
