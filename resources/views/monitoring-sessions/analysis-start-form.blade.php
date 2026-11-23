<form method="POST" action="{{ route('monitoring-sessions.processing-jobs.store', $monitoringSession) }}" class="flex shrink-0 flex-col gap-2">
    @csrf
    @if ($modelConfidenceThreshold === null)
        <p id="analysis-confidence" class="text-xs leading-5 text-amber-800">The shared confidence threshold is unavailable. Contact an administrator.</p>
    @else
        <p id="analysis-confidence" class="text-xs leading-5 text-slate-600">YOLO confidence threshold: {{ $modelConfidenceThreshold }}</p>
    @endif
    <button type="submit" aria-describedby="analysis-confidence" @disabled($modelConfidenceThreshold === null) class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-lagoon-800 px-4 py-2 text-sm font-semibold text-white enabled:hover:bg-ocean-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700 disabled:cursor-not-allowed disabled:opacity-60 sm:w-fit">{{ $buttonLabel }}</button>
</form>
