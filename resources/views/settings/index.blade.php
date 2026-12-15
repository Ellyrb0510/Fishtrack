@extends('layouts.app')

@section('title', $isAdministrator ? 'Detection engine' : 'Settings')
@section('page-heading', $isAdministrator ? 'Administration' : 'Settings')

@section('content')
    @php($modelIsLoaded = ($modelStatus['availability'] ?? null) === 'available' && ($modelStatus['load_status'] ?? null) === 'loaded')
    @php($speciesPhotos = config('model-species', []))
    @php($modelFilename = is_string($modelStatus['model_file'] ?? null) && trim($modelStatus['model_file']) !== '' ? basename(str_replace('\\', '/', $modelStatus['model_file'])) : 'Unavailable')
    @php($modelServiceStatus = match (true) {
        $modelIsLoaded => 'Ready for video analysis',
        ($modelStatus['availability'] ?? null) === 'available' => 'Model is not ready for analysis',
        default => 'Video analysis is temporarily unavailable',
    })

    <div @class([
        'flex w-full flex-col gap-6' => $isAdministrator,
        'mx-auto flex w-full max-w-7xl flex-col gap-8' => ! $isAdministrator,
    ])>
        @if ($isAdministrator)
            <header id="model-settings" class="scroll-mt-24 flex flex-col gap-2">
                <h2 class="text-2xl font-semibold tracking-tight text-slate-950">Detection engine</h2>
                <p class="text-sm leading-6 text-slate-600">Manage the fish detection model and analysis configuration.</p>
            </header>
        @else
            <header class="flex flex-col gap-2">
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-lagoon-700">Personalize FishTrack</p>
                <h2 class="text-3xl font-semibold tracking-tight text-slate-950">Settings</h2>
                <p class="max-w-3xl text-sm leading-6 text-slate-600">Set defaults for new surveys and check the detection engine’s availability.</p>
            </header>
        @endif

        @if (session('status'))
            <div role="status" class="rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-900">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
        @endif

        @if ($isAdministrator)
            <section class="grid gap-6 lg:grid-cols-2">
                <article class="flex min-w-0 flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6" aria-labelledby="model-information-heading">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex flex-col gap-1">
                            <h3 id="model-information-heading" class="text-base font-semibold text-slate-900">Model information</h3>
                            <p class="text-sm text-slate-500">Fish identification service</p>
                        </div>
                        @if ($modelIsLoaded)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-teal-50 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-teal-800"><span class="size-1.5 rounded-full bg-teal-600"></span>Online</span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-amber-800"><span class="size-1.5 rounded-full bg-amber-500"></span>Offline</span>
                        @endif
                    </div>

                    <dl class="grid gap-3 rounded-xl bg-slate-50 p-4">
                        <div>
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Active model</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $modelIsLoaded ? 'FishTrack fish detection model' : 'No model loaded' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Model filename</dt>
                            <dd class="mt-1 break-all text-sm font-medium text-slate-800">{{ $modelFilename }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Service status</dt>
                            <dd class="mt-1 text-sm font-medium {{ $modelIsLoaded ? 'text-teal-700' : 'text-amber-800' }}">{{ $modelServiceStatus }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Analysis capabilities</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-800">Fish detection and movement tracking</dd>
                        </div>
                    </dl>
                </article>

                <article class="flex min-w-0 flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6" aria-labelledby="detection-configuration-heading">
                    <div class="flex flex-col gap-1">
                        <h3 id="detection-configuration-heading" class="text-base font-semibold text-slate-900">Detection configuration</h3>
                        <p class="text-sm leading-6 text-slate-500">Minimum model confidence required to accept a fish detection.</p>
                    </div>

                    <form action="{{ route('admin.model-settings.confidence-threshold.update') }}" method="POST" class="flex flex-col gap-4">
                        @csrf
                        @method('PUT')
                        <div class="flex flex-col gap-1.5">
                            <label for="confidence_threshold" class="text-sm font-semibold text-slate-800">Detection confidence threshold</label>
                            <input id="confidence_threshold" name="confidence_threshold" type="number" value="{{ old('confidence_threshold', $modelConfidenceThreshold) }}" required min="0.000" max="1.000" step="0.001" inputmode="decimal" aria-describedby="confidence-help confidence-interpretation" aria-invalid="{{ $errors->has('confidence_threshold') ? 'true' : 'false' }}" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 outline-none sm:max-w-48">
                            <p id="confidence-help" class="text-xs leading-5 text-slate-500">Use a value from 0.000 to 1.000. Changes apply only to newly queued analyses; each analysis keeps its saved threshold.</p>
                            <p id="confidence-interpretation" class="text-xs leading-5 text-slate-600"><span class="font-semibold text-slate-700">Interpretation:</span> Detections scoring below the threshold are filtered out. Raising it is stricter and may also filter out real fish; lowering it keeps more candidates, including uncertain ones. This score does not represent overall model accuracy.</p>
                            @error('confidence_threshold')
                                <p class="text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                        @if ($modelConfidenceThreshold === null)
                            <p class="text-xs leading-5 text-amber-800">The shared confidence threshold is unavailable. New analyses require a valid threshold.</p>
                        @endif
                        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-lagoon-800 px-4 py-2 text-sm font-semibold text-white transition hover:bg-ocean-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700 sm:self-start">Save threshold</button>
                    </form>
                </article>
            </section>
        @else
            <section class="grid items-start gap-6 xl:grid-cols-[minmax(0,1.2fr)_minmax(19rem,0.8fr)]">
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
                    <div class="flex flex-col gap-1">
                        <h3 class="text-base font-semibold text-slate-900">Your monitoring preferences</h3>
                        <p class="text-sm leading-6 text-slate-500">Set the default survey site for your account.</p>
                    </div>

                    <form action="{{ route('settings.update') }}" method="POST" class="mt-6 flex flex-col gap-5">
                        @csrf
                        @method('PUT')

                        <div class="flex flex-col gap-1.5">
                            <label for="preferred_study_site" class="text-sm font-semibold text-slate-800">Default survey site</label>
                            <input id="preferred_study_site" name="preferred_study_site" type="text" value="{{ old('preferred_study_site', auth()->user()->preferred_study_site) }}" maxlength="150" placeholder="Pujada Bay, Barangay Bobon" aria-describedby="site-help" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 outline-none placeholder:text-slate-400">
                            <p id="site-help" class="text-xs leading-5 text-slate-500">Used to prefill the survey site when you create your next monitoring session. Existing sessions are unchanged.</p>
                            @error('preferred_study_site')
                                <p class="text-xs text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                            <button type="submit" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl bg-lagoon-800 px-4 py-2 text-sm font-semibold text-white transition hover:bg-ocean-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700">Save preferences</button>
                        </div>
                    </form>
                </article>

                <article id="model-settings" class="order-first flex scroll-mt-24 flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex flex-col gap-1">
                            <h3 class="text-base font-semibold text-slate-900">Detection engine</h3>
                            <p class="text-sm text-slate-500">Fish identification service</p>
                        </div>
                        @if ($modelIsLoaded)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-teal-50 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-teal-800"><span class="size-1.5 rounded-full bg-teal-600"></span>Online</span>
                        @else
                            <span class="inline-flex w-fit rounded-full bg-amber-50 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-amber-800">Unavailable</span>
                        @endif
                    </div>

                    <dl class="grid gap-3 rounded-xl bg-slate-50 p-4">
                        <div>
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Active model</dt>
                            <dd class="mt-1 break-all text-sm font-semibold text-slate-800">{{ $modelIsLoaded ? ($modelStatus['model_file'] ?? 'Name unavailable') : 'No model loaded' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Service status</dt>
                            <dd class="mt-1 text-sm font-medium {{ $modelIsLoaded ? 'text-teal-700' : 'text-amber-800' }}">{{ $modelIsLoaded ? 'Ready for video analysis' : 'Video analysis is temporarily unavailable' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Analysis capabilities</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-800">Fish detection and movement tracking</dd>
                        </div>
                    </dl>

                    <div class="border-t border-slate-100 pt-5">
                        <dl class="flex flex-col gap-1">
                            <dt class="text-sm font-semibold text-slate-800">Detection confidence threshold</dt>
                            <dd class="text-sm font-medium text-slate-800 tabular-nums">{{ $modelConfidenceThreshold ?? 'Unavailable' }}</dd>
                            <dd class="text-xs leading-5 text-slate-500">Managed by your administrator for all accounts.</dd>
                        </dl>

                        @if ($modelConfidenceThreshold === null)
                            <p class="mt-2 text-xs leading-5 text-amber-800">The shared confidence threshold is unavailable. New analyses require a valid threshold.</p>
                        @endif
                    </div>

                    @unless ($modelIsLoaded)
                        <p class="text-xs leading-5 text-slate-500">You can still manage surveys and upload footage. Contact your system administrator if analysis remains unavailable.</p>
                    @endunless
                </article>
            </section>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.02]" aria-labelledby="species-classes-heading">
            <div @class([
                'flex flex-wrap items-center justify-between gap-3' => $isAdministrator,
                'flex flex-col gap-1' => ! $isAdministrator,
                'border-b border-slate-100 px-5 py-4 sm:px-6',
            ])>
                <div class="flex flex-col gap-1">
                    <h3 id="species-classes-heading" class="text-base font-semibold text-slate-900">Supported model classes</h3>
                    <p class="text-sm leading-5 text-slate-500">Names come from the loaded checkpoint. FishTrack does not assign species outside these trained classes.</p>
                </div>
                @if ($isAdministrator)
                    <span class="shrink-0 rounded-full bg-lagoon-50 px-2.5 py-1 text-xs font-semibold text-lagoon-800">{{ number_format($modelClasses->count()) }} {{ \Illuminate\Support\Str::plural('class', $modelClasses->count()) }}</span>
                @endif
            </div>

            @if ($modelClasses->isNotEmpty())
                <ul class="grid gap-px bg-slate-100 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($modelClasses as $modelClass)
                        @php($species = $modelClass['species'])
                        @php($photoSlug = \Illuminate\Support\Str::slug($modelClass['name']))
                        @php($speciesPhoto = $speciesPhotos[$photoSlug] ?? null)
                        <li class="flex min-h-28 flex-col gap-2 bg-white p-5">
                            <div class="flex items-start gap-3">
                                @if ($speciesPhoto)
                                    <img src="{{ asset('model-species/'.$photoSlug.'.jpg') }}" alt="{{ $speciesPhoto['scientific_name'] }}" width="96" height="64" loading="lazy" decoding="async" class="h-16 w-24 shrink-0 rounded-lg bg-slate-100 object-contain">
                                @else
                                    <span aria-hidden="true" class="grid h-16 w-24 shrink-0 place-items-center rounded-lg bg-slate-100 text-2xl grayscale">🐟</span>
                                @endif
                                <div class="flex min-w-0 flex-1 flex-wrap items-start justify-between gap-x-2 gap-y-1">
                                    <div class="min-w-0">
                                        <h4 class="wrap-anywhere text-sm font-semibold text-slate-900">{{ $species?->name ?? $modelClass['name'] }}</h4>
                                        @if ($species?->scientific_name)
                                            <p class="wrap-anywhere text-xs italic text-slate-500">{{ $species->scientific_name }}</p>
                                        @endif
                                    </div>
                                    <span class="shrink-0 rounded-full bg-lagoon-50 px-2 py-1 text-[10px] font-bold text-lagoon-800">Class {{ $modelClass['class_id'] }}</span>
                                </div>
                            </div>
                            @if ($species?->description)
                                <p class="text-xs leading-5 text-slate-600">{{ $species->description }}</p>
                            @else
                                <p class="text-xs leading-5 text-slate-500">No additional species notes are configured.</p>
                            @endif
                        </li>
                    @endforeach
                </ul>

                <details class="border-t border-slate-100 px-5 py-4 text-xs leading-5 text-slate-600 sm:px-6">
                    <summary class="w-fit cursor-pointer font-semibold text-lagoon-700">Fish photo credits</summary>
                    <ul class="mt-2 grid gap-1.5">
                        @foreach ($speciesPhotos as $photo)
                            <li>
                                <a href="{{ $photo['source_url'] }}" class="font-medium text-lagoon-700 underline"><i>{{ $photo['scientific_name'] }}</i></a>
                                by {{ $photo['author'] }} ·
                                @if ($photo['license_url'])
                                    <a href="{{ $photo['license_url'] }}" class="text-lagoon-700 underline">{{ $photo['license'] }}</a>
                                @else
                                    {{ $photo['license'] }}
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </details>
            @else
                <p class="px-5 py-8 text-sm leading-6 text-slate-500 sm:px-6">Supported classes are currently unavailable.</p>
            @endif
        </section>
    </div>
@endsection
