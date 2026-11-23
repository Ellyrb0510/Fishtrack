<details class="group border-t border-slate-100">
    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 px-4 text-xs font-semibold text-lagoon-800 hover:bg-lagoon-50/60 focus-visible:-outline-offset-2 focus-visible:outline-2 focus-visible:outline-lagoon-700 sm:px-5 [&::-webkit-details-marker]:hidden">
        <span>What the values mean</span>
        <span aria-hidden="true" class="mr-0.5 size-1.5 -translate-y-0.5 rotate-45 border-r border-b border-current transition-transform group-open:translate-y-0.5 group-open:rotate-[225deg]"></span>
    </summary>
    <dl class="grid gap-3 bg-slate-50/80 px-4 py-4 text-xs leading-5 sm:px-5 @if ($wide ?? false) lg:grid-cols-3 lg:gap-5 @endif">
        @foreach ($valueMeanings as $valueLabel => $meaning)
            <div>
                <dt class="font-semibold text-ocean-950">{{ $valueLabel }}</dt>
                <dd class="text-slate-600">{{ $meaning }}</dd>
            </div>
        @endforeach
    </dl>
</details>
