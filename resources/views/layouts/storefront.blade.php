@php
    $settingsService = app(\App\Services\SettingsService::class);
    $cacheService = app(\App\Services\CacheService::class);
    $cartItemCount = app(\App\Services\CartService::class)->itemCount(request());
    $siteSettings = $settingsService->all();
    $cssVars = $settingsService->cssVariables();
    $socials = $settingsService->socialLinks();
    $footerPages = $cacheService->footerPages();
    $siteName = $siteSettings['site_name'] ?? config('app.name', 'RepairSource B2B');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if ($metaDescription)
        <meta name="description" content="{{ $metaDescription }}">
    @endif
    <title>{{ $title ? $title . ' — ' . $siteName : $siteName }}</title>

    @if (! empty($siteSettings['site_favicon']))
        <link rel="icon" href="{{ asset('storage/' . $siteSettings['site_favicon']) }}">
    @endif

    <style>
        :root {
            @foreach ($cssVars as $var => $rgb)
                {{ $var }}: {{ $rgb }};
            @endforeach
        }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface text-ink font-sans antialiased min-h-screen flex flex-col">
    {{-- Sticky Header --}}
    <header x-data="{ mobileMenu: false }" class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                @if (! empty($siteSettings['site_logo']))
                    <img src="{{ asset('storage/' . $siteSettings['site_logo']) }}" alt="{{ $siteName }}" class="h-9 w-auto object-contain">
                @else
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-primary text-white font-bold text-sm">
                        {{ strtoupper(substr((string) $siteName, 0, 2)) }}
                    </span>
                @endif
                <span class="font-bold text-lg tracking-tight text-secondary">{{ $siteName }}</span>
            </a>

            <form action="{{ route('search') }}" method="GET" class="hidden md:flex flex-1 max-w-md">
                <input
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Search part name, model, or part code..."
                    class="w-full rounded-l-lg border-slate-300 text-sm focus:border-primary focus:ring-primary"
                >
                <button type="submit" class="px-4 py-2 rounded-r-lg bg-primary text-white text-sm font-medium hover:opacity-90">
                    Search
                </button>
            </form>

            <nav class="hidden md:flex items-center gap-5 text-sm font-medium text-slate-700">
                <a href="{{ route('brands.index') }}" class="hover:text-primary transition">Brands</a>
                <a href="{{ route('orders.track') }}" class="hover:text-primary transition">Track Order</a>
                <a href="{{ route('cart.index') }}" class="hover:text-primary transition inline-flex items-center gap-1.5">
                    <span>Cart</span>
                    <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-primary text-white text-xs font-bold tabular-nums">{{ $cartItemCount }}</span>
                </a>
                @auth
                    @if (auth()->user()->is_admin)
                        <a href="{{ route('admin.dashboard') }}" class="text-primary font-semibold hover:underline">Admin Panel</a>
                    @else
                        <a href="{{ route('account.index') }}" class="hover:text-primary transition font-semibold">My Account</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="text-slate-500 hover:text-rose-600">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="hover:text-primary transition">Login</a>
                    <a href="{{ route('register') }}" class="px-3.5 py-1.5 rounded-lg bg-primary text-white hover:opacity-90">Register</a>
                @endauth
            </nav>

            <button type="button" @click="mobileMenu = !mobileMenu" class="md:hidden p-2 rounded-lg border border-slate-200 text-slate-700">
                <span class="sr-only">Toggle Menu</span>☰
            </button>
        </div>

        <div x-show="mobileMenu" x-cloak class="md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-3">
            <form action="{{ route('search') }}" method="GET" class="flex">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search parts or models..." class="w-full rounded-l-lg border-slate-300 text-sm">
                <button type="submit" class="px-3 py-2 rounded-r-lg bg-primary text-white text-sm font-medium">Go</button>
            </form>
            <div class="flex flex-col gap-2 text-sm font-medium">
                <a href="{{ route('brands.index') }}" class="py-1 text-slate-700">Brands</a>
                <a href="{{ route('orders.track') }}" class="py-1 text-slate-700">Track Order</a>
                <a href="{{ route('cart.index') }}" class="py-1 text-slate-700">Cart ({{ $cartItemCount }})</a>
                @auth
                    @if (auth()->user()->is_admin)
                        <a href="{{ route('admin.dashboard') }}" class="py-1 text-primary font-semibold">Admin Panel</a>
                    @else
                        <a href="{{ route('account.index') }}" class="py-1 text-primary font-semibold">My Account</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="pt-1">
                        @csrf
                        <button type="submit" class="py-1 text-rose-600 font-medium">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="py-1 text-slate-700">Login</a>
                    <a href="{{ route('register') }}" class="py-1 text-primary font-semibold">Register</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        @if (session('status'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-4">
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-4">
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ session('error') }}
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-4">
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{ $slot }}
    </main>

    {{-- Footer --}}
    <footer class="bg-secondary text-slate-300 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="space-y-3">
                <div class="flex items-center gap-2.5">
                    @if (! empty($siteSettings['site_logo']))
                        <img src="{{ asset('storage/' . $siteSettings['site_logo']) }}" alt="{{ $siteName }}" class="h-8 w-auto object-contain bg-white rounded px-1.5 py-0.5">
                    @endif
                    <span class="font-bold text-lg text-white">{{ $siteName }}</span>
                </div>
                @if (! empty($siteSettings['footer_text']))
                    <p class="text-sm text-slate-400 leading-relaxed">{{ $siteSettings['footer_text'] }}</p>
                @endif
            </div>

            <div class="space-y-2 text-sm">
                <h3 class="font-semibold text-white uppercase tracking-wider text-xs">Information & Policies</h3>
                <ul class="space-y-1.5">
                    @foreach ($footerPages as $footerPage)
                        <li>
                            <a href="{{ route('pages.show', $footerPage) }}" class="hover:text-accent transition">
                                {{ $footerPage->title }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="space-y-2 text-sm">
                <h3 class="font-semibold text-white uppercase tracking-wider text-xs">Wholesale Desk</h3>
                @if (! empty($siteSettings['contact_phone']))
                    <p>Phone: <span class="text-white">{{ $siteSettings['contact_phone'] }}</span></p>
                @endif
                @if (! empty($siteSettings['contact_email']))
                    <p>Email: <span class="text-white">{{ $siteSettings['contact_email'] }}</span></p>
                @endif
                @if (! empty($siteSettings['contact_address']))
                    <p class="text-slate-400">{{ $siteSettings['contact_address'] }}</p>
                @endif
                @if (! empty($socials))
                    <div class="flex flex-wrap gap-3 pt-2">
                        @foreach ($socials as $network => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="text-xs uppercase tracking-wide text-accent hover:underline">
                                {{ $network }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        <div class="border-t border-white/10 py-4 px-4 text-center text-xs text-slate-400">
            &copy; {{ date('Y') }} {{ $siteName }}. All rights reserved.
        </div>
    </footer>
</body>
</html>
