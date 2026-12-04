<x-admin-layout title="Site Settings" header="Site Settings & Theme">
    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm max-w-3xl space-y-6">
        @csrf
        @method('PUT')

        <div class="space-y-4">
            <h2 class="text-base font-semibold text-slate-900">Branding & Theme Colors</h2>
            <x-admin.input label="Site Name" name="site_name" :value="$settings['site_name'] ?? ''" required />

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-admin.input label="Primary Color" name="primary_color" type="color" :value="$settings['primary_color'] ?? '#0F4C81'" class="h-10 p-1" required />
                <x-admin.input label="Secondary Color" name="secondary_color" type="color" :value="$settings['secondary_color'] ?? '#1E293B'" class="h-10 p-1" required />
                <x-admin.input label="Accent Color" name="accent_color" type="color" :value="$settings['accent_color'] ?? '#F59E0B'" class="h-10 p-1" required />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-admin.input label="Site Logo (JPEG, PNG, WebP)" name="site_logo" type="file" accept="image/jpeg,image/png,image/webp" />
                    @if (!empty($settings['site_logo']))
                        <img src="{{ asset('storage/' . $settings['site_logo']) }}" alt="Logo" class="mt-2 h-12 rounded border border-slate-200 p-1">
                    @endif
                </div>
                <div>
                    <x-admin.input label="Favicon (PNG, ICO, WebP)" name="site_favicon" type="file" accept="image/png,image/webp,image/x-icon" />
                    @if (!empty($settings['site_favicon']))
                        <img src="{{ asset('storage/' . $settings['site_favicon']) }}" alt="Favicon" class="mt-2 h-8 w-8 rounded border border-slate-200 p-1">
                    @endif
                </div>
            </div>
        </div>

        <div class="space-y-4 border-t border-slate-200 pt-5">
            <h2 class="text-base font-semibold text-slate-900">WhatsApp & Business Contact</h2>
            <x-admin.input label="WhatsApp Order Number (with country code)" name="whatsapp_order_number" :value="$settings['whatsapp_order_number'] ?? ''" required />
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-admin.input label="Contact Email" name="contact_email" type="email" :value="$settings['contact_email'] ?? ''" />
                <x-admin.input label="Contact Phone" name="contact_phone" :value="$settings['contact_phone'] ?? ''" />
            </div>
            <x-admin.textarea label="Business Address" name="contact_address" rows="2" :value="$settings['contact_address'] ?? ''" />
            <x-admin.textarea label="Footer Text" name="footer_text" rows="2" :value="$settings['footer_text'] ?? ''" />
        </div>

        <div class="space-y-4 border-t border-slate-200 pt-5">
            <h2 class="text-base font-semibold text-slate-900">Social Links</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-admin.input label="Instagram URL" name="social_instagram" type="url" :value="$socials['instagram'] ?? ''" />
                <x-admin.input label="Facebook URL" name="social_facebook" type="url" :value="$socials['facebook'] ?? ''" />
                <x-admin.input label="YouTube URL" name="social_youtube" type="url" :value="$socials['youtube'] ?? ''" />
            </div>
        </div>

        <button type="submit" class="px-6 py-2.5 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">Save Settings</button>
    </form>
</x-admin-layout>
