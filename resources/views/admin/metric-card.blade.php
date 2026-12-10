<div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
    <dt class="flex flex-col-reverse items-start justify-between gap-2 text-sm font-medium leading-5 text-slate-600 sm:flex-row sm:items-center">
        {{ $label }}
        @include('admin.card-icon', ['icon' => $icon])
    </dt>
    <dd class="mt-2 text-2xl font-semibold tracking-tight wrap-anywhere text-slate-950 tabular-nums sm:text-3xl">{{ $value }}</dd>
    @if ($detail ?? null)
        <dd class="mt-1 text-xs text-slate-600">{{ $detail }}</dd>
    @endif
</div>
