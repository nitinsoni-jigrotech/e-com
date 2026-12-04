<x-admin-layout :title="$coupon->exists ? 'Edit Coupon' : 'Add Coupon'" :header="$coupon->exists ? 'Edit Coupon: ' . $coupon->code : 'Add Coupon'">
    <form method="POST"
          action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}"
          class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm max-w-2xl space-y-4">
        @csrf
        @if ($coupon->exists) @method('PUT') @endif

        <x-admin.input label="Coupon Code" name="code" :value="$coupon->code" class="uppercase font-mono" required />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-admin.select label="Type" name="type" :options="['fixed' => 'Fixed Amount (INR)', 'percent' => 'Percentage (%)']" :selected="$coupon->type" required />
            <x-admin.input label="Discount Value" name="value" type="number" step="0.01" min="0.01" :value="$coupon->value" required />
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-admin.input label="Min Order Amount" name="min_order_amount" type="number" step="0.01" min="0" :value="$coupon->min_order_amount" />
            <x-admin.input label="Max Discount Cap" name="max_discount" type="number" step="0.01" min="0" :value="$coupon->max_discount" />
            <x-admin.input label="Usage Limit" name="usage_limit" type="number" min="1" :value="$coupon->usage_limit" />
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-admin.input label="Starts At" name="starts_at" type="datetime-local" :value="$coupon->starts_at?->format('Y-m-d\TH:i')" />
            <x-admin.input label="Ends At" name="ends_at" type="datetime-local" :value="$coupon->ends_at?->format('Y-m-d\TH:i')" />
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active)) class="rounded border-slate-300 text-primary focus:ring-primary">
            Active
        </label>

        <div class="pt-2 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">Save Coupon</button>
            <a href="{{ route('admin.coupons.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm text-slate-700">Cancel</a>
        </div>
    </form>
</x-admin-layout>
