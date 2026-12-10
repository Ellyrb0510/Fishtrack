@php
    $showSamplingErrors = old('sampling_form') === $samplingForm;
    $protocolValue = $showSamplingErrors ? old('sampling_protocol') : ($samplingSurvey->sampling_protocol ?? '');
    $effortValue = $showSamplingErrors ? old('sampling_effort_seconds') : ($samplingSurvey->sampling_effort_seconds ?? '');
@endphp
<fieldset class="flex flex-col gap-2 rounded-xl border border-slate-200 px-3 pb-3 pt-1">
    <legend class="px-1 text-xs font-semibold text-slate-700">Sampling records <span class="font-normal text-slate-500">(optional)</span></legend>
    <p class="text-xs leading-5 text-slate-600">Reuse a protocol code only for surveys with comparable coverage, camera setup, visibility, target species, and model and tracker settings. Include the survey date and the actual video time surveyed. Letters, numbers, spaces, hyphens, and underscores only.</p>
    <input type="hidden" name="sampling_form" value="{{ $samplingForm }}">
    <div class="grid gap-3 sm:grid-cols-2">
        <label class="flex flex-col gap-1 text-xs font-medium text-slate-700">
            Sampling protocol code
            <input name="sampling_protocol" type="text" maxlength="80" placeholder="bobon-transect-v1" value="{{ is_scalar($protocolValue) ? $protocolValue : '' }}" class="min-h-10 rounded-lg border border-slate-300 px-3 text-sm">
            @if ($showSamplingErrors)
                @error('sampling_protocol')<span class="text-rose-700">{{ $message }}</span>@enderror
            @endif
        </label>
        <label class="flex flex-col gap-1 text-xs font-medium text-slate-700">
            Sampling effort (seconds)
            <input name="sampling_effort_seconds" type="number" min="1" max="4294967295" step="1" value="{{ is_scalar($effortValue) ? $effortValue : '' }}" class="min-h-10 rounded-lg border border-slate-300 px-3 text-sm">
            @if ($showSamplingErrors)
                @error('sampling_effort_seconds')<span class="text-rose-700">{{ $message }}</span>@enderror
            @endif
        </label>
    </div>
</fieldset>
