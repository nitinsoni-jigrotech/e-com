<x-guest-layout title="Forgot Password">
    <div class="mb-4 text-center space-y-1">
        <h1 class="text-xl font-bold text-secondary">Reset Your Password</h1>
        <p class="text-xs text-slate-500">Enter your email address and we will send you a password reset link.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <button type="submit" class="w-full py-3 rounded-xl bg-primary text-white text-sm font-bold hover:opacity-90 transition">
            Email Password Reset Link
        </button>

        <div class="pt-3 border-t border-slate-100 text-center text-xs text-slate-600">
            <a href="{{ route('login') }}" class="text-primary font-semibold hover:underline">&larr; Back to Login</a>
        </div>
    </form>
</x-guest-layout>
