@props([
    'headers' => [],
])

<div class="overflow-x-auto bg-white rounded-xl border border-slate-200 shadow-sm">
    <table {{ $attributes->merge(['class' => 'min-w-full divide-y divide-slate-200 text-sm text-left']) }}>
        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
            @if (isset($head))
                {{ $head }}
            @elseif (! empty($headers))
                <tr>
                    @foreach ($headers as $header)
                        <th scope="col" class="px-4 py-3 whitespace-nowrap">{{ $header }}</th>
                    @endforeach
                </tr>
            @endif
        </thead>
        <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
            {{ $slot }}
        </tbody>
    </table>
</div>
