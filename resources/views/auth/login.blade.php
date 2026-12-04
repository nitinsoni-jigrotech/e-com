<x-guest-layout title="Login">
    <div class="mb-6 text-center space-y-1">
        <h1 class="text-2xl font-bold text-secondary">Wholesale Account Login</h1>
        <p class="text-xs text-slate-500">Sign in to manage orders or access your wholesale dashboard.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <div>
            <label for="password" class="block text-xs font-semibold text-slate-700 mb-1">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                   class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <div class="flex items-center justify-between text-xs">
            <label for="remember_me" class="inline-flex items-center gap-2 text-slate-600">
                <input id="remember_me" type="checkbox" name="remember" class="rounded border-slate-300 text-primary focus:ring-primary">
                Remember me
            </label>

            @if (Route::has('password.request'))
                <a class="text-primary hover:underline font-medium" href="{{ route('password.request') }}">
                    Forgot password?
                </a>
            @endif
        </div>

        <button type="submit" class="w-full py-3 rounded-xl bg-primary text-white text-sm font-bold hover:opacity-90 transition">
            Log in
        </button>

        <div class="pt-3 border-t border-slate-100 text-center text-xs text-slate-600">
            New wholesale buyer?
            <a href="{{ route('register') }}" class="text-primary font-semibold hover:underline ml-1">Naya account banao</a>
        </div>
    </form>
</x-guest-layout>
