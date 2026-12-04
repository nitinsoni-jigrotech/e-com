<x-guest-layout title="Register">
    <div class="mb-6 text-center space-y-1">
        <h1 class="text-2xl font-bold text-secondary">Create Wholesale Account</h1>
        <p class="text-xs text-slate-500">Register your repair shop for faster wholesale checkout &amp; order tracking.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="name" class="block text-xs font-semibold text-slate-700 mb-1">Full Name <span class="text-rose-600">*</span></label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>

            <div>
                <label for="phone" class="block text-xs font-semibold text-slate-700 mb-1">Phone / WhatsApp <span class="text-rose-600">*</span></label>
                <input id="phone" type="text" name="phone" value="{{ old('phone') }}" placeholder="10-digit mobile" required autocomplete="tel"
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                <x-input-error :messages="$errors->get('phone')" class="mt-1" />
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="shop_name" class="block text-xs font-semibold text-slate-700 mb-1">Shop / Business Name <span class="text-rose-600">*</span></label>
                <input id="shop_name" type="text" name="shop_name" value="{{ old('shop_name') }}" required
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                <x-input-error :messages="$errors->get('shop_name')" class="mt-1" />
            </div>

            <div>
                <label for="gst_number" class="block text-xs font-semibold text-slate-700 mb-1">GST Number (Optional)</label>
                <input id="gst_number" type="text" name="gst_number" value="{{ old('gst_number') }}" maxlength="15" placeholder="15-char GSTIN"
                       class="w-full rounded-lg border-slate-300 text-sm uppercase font-mono focus:border-primary focus:ring-primary">
                <x-input-error :messages="$errors->get('gst_number')" class="mt-1" />
            </div>
        </div>

        <div>
            <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address <span class="text-rose-600">*</span></label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                   class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="password" class="block text-xs font-semibold text-slate-700 mb-1">Password <span class="text-rose-600">*</span></label>
                <input id="password" type="password" name="password" required autocomplete="new-password"
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                <x-input-error :messages="$errors->get('password')" class="mt-1" />
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1">Confirm Password <span class="text-rose-600">*</span></label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
            </div>
        </div>

        <button type="submit" class="w-full py-3 rounded-xl bg-primary text-white text-sm font-bold hover:opacity-90 transition">
            Register Wholesale Account
        </button>

        <div class="pt-3 border-t border-slate-100 text-center text-xs text-slate-600">
            <a href="{{ route('login') }}" class="text-primary font-semibold hover:underline">Pehle se account hai? Login</a>
        </div>
    </form>
</x-guest-layout>
