@php
    $settingsService = app(\App\Services\SettingsService::class);
    $siteSettings = $settingsService->all();
    $cssVars = $settingsService->cssVariables();
    $siteName = $siteSettings['site_name'] ?? config('app.name', 'RepairSource B2B');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' — ' : '' }}Admin | {{ $siteName }}</title>

    @if (!empty($siteSettings['site_favicon']))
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
<body class="bg-surface text-ink font-sans antialiased">
<div x-data="{ sidebarOpen: false }" class="min-h-screen flex">
    {{-- Mobile overlay --}}
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed inset-y-0 left-0 z-40 w-64 bg-secondary text-slate-100 transition-transform duration-200 lg:static lg:translate-x-0 flex flex-col shrink-0"
    >
        <div class="h-16 px-5 flex items-center justify-between border-b border-white/10">
            <a href="{{ route('admin.dashboard') }}" class="font-bold text-base tracking-tight text-white truncate">
                {{ $siteName }} <span class="text-xs font-medium text-accent ml-1">Admin</span>
            </a>
            <button type="button" @click="sidebarOpen = false" class="lg:hidden text-slate-300 hover:text-white">✕</button>
        </div>

        @php
            $navGroups = [
                'Overview' => [
                    ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'pattern' => 'admin.dashboard'],
                    ['label' => 'Orders', 'route' => 'admin.orders.index', 'pattern' => 'admin.orders.*'],
                ],
                'Catalog' => [
                    ['label' => 'Brands', 'route' => 'admin.brands.index', 'pattern' => 'admin.brands.*'],
                    ['label' => 'Device Models', 'route' => 'admin.models.index', 'pattern' => 'admin.models.*'],
                    ['label' => 'Categories', 'route' => 'admin.categories.index', 'pattern' => 'admin.categories.*'],
                    ['label' => 'Quality Tiers', 'route' => 'admin.quality-tiers.index', 'pattern' => 'admin.quality-tiers.*'],
                    ['label' => 'Attributes', 'route' => 'admin.attributes.index', 'pattern' => 'admin.attributes.*'],
                    ['label' => 'Products', 'route' => 'admin.products.index', 'pattern' => 'admin.products.*'],
                    ['label' => 'Inventory', 'route' => 'admin.inventory.index', 'pattern' => 'admin.inventory.*'],
                ],
                'Marketing & Site' => [
                    ['label' => 'Coupons', 'route' => 'admin.coupons.index', 'pattern' => 'admin.coupons.*'],
                    ['label' => 'Banners', 'route' => 'admin.banners.index', 'pattern' => 'admin.banners.*'],
                    ['label' => 'CMS Pages', 'route' => 'admin.pages.index', 'pattern' => 'admin.pages.*'],
                    ['label' => 'Settings', 'route' => 'admin.settings.edit', 'pattern' => 'admin.settings.*'],
                ],
            ];
        @endphp

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
            @foreach ($navGroups as $group => $items)
                <div>
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">{{ $group }}</p>
                    <div class="space-y-1">
                        @foreach ($items as $item)
                            @php $active = request()->routeIs($item['pattern']); @endphp
                            <a href="{{ route($item['route']) }}"
                               class="block px-3 py-2 rounded-lg text-sm font-medium transition {{ $active ? 'bg-primary text-white shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        <div class="p-4 border-t border-white/10 text-xs text-slate-300 space-y-2">
            <div class="truncate font-medium text-white">{{ auth()->user()->name }}</div>
            <div class="flex items-center justify-between gap-2">
                <a href="{{ route('home') }}" class="text-slate-300 hover:text-white underline">View Site</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-rose-300 hover:text-rose-200 font-medium">Logout</button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main area --}}
    <div class="flex-1 min-w-0 flex flex-col">
        <header class="h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4 sticky top-0 z-20">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50">
                    <span class="sr-only">Open sidebar</span>☰
                </button>
                <h1 class="text-lg font-semibold text-slate-900 truncate">{{ $header ?? ($title ?? 'Admin Panel') }}</h1>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                @isset($actions)
                    <div class="flex items-center gap-2">{{ $actions }}</div>
                @endisset
                <a href="{{ route('home') }}" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    View Site
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100">
                        Logout
                    </button>
                </form>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 space-y-6">
            @if (session('status'))
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="font-semibold mb-1">Please fix the following errors:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
