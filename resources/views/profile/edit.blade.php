<x-storefront-layout title="Edit Profile">
    <section class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold text-secondary">Profile Settings</h1>
            <a href="{{ auth()->user()->is_admin ? route('admin.dashboard') : route('account.index') }}" class="text-sm text-primary font-semibold hover:underline">
                &larr; Back to Account
            </a>
        </div>

        <div class="p-6 sm:p-8 bg-white border border-slate-200 shadow-sm rounded-2xl">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="p-6 sm:p-8 bg-white border border-slate-200 shadow-sm rounded-2xl">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="p-6 sm:p-8 bg-white border border-slate-200 shadow-sm rounded-2xl">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </section>
</x-storefront-layout>
