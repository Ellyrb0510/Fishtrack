@extends('layouts.public')

@section('title', 'Reef monitoring in Mati City')

@section('content')
    @php
        $features = [
            ['scan', 'Automated Fish Detection', 'Locate visible fish in recorded underwater footage with a trained computer vision model.'],
            ['fish', 'Fish Species Identification', 'Assign detections to supported species and keep unclassified fish visible in the results.'],
            ['count', 'Fish Population Counting', 'Track fish across frames to estimate the number of distinct fish observed in a recording.'],
            ['video', 'Underwater Video Analysis', 'Follow processing, inspect detections and review the annotated survey video.'],
            ['chart', 'Population Analytics and Visualization', 'Review estimated abundance, species composition and biodiversity measures.'],
            ['history', 'Historical Monitoring Records', 'Revisit previous surveys, processing runs and observations from the workspace.'],
            ['report', 'Monitoring Report Generation', 'Review survey summaries and export results as CSV for further analysis.'],
        ];
        $steps = [
            ['Upload Underwater Footage', 'Add a recorded underwater video and associate it with a monitoring session.'],
            ['Intelligent Processing', 'Run the trained computer vision model on the footage.'],
            ['Detection and Identification', 'Locate visible fish, assign supported species labels and estimate counts across frames.'],
            ['Monitoring Insights', 'Review observations, compare survey measures and generate reports.'],
        ];
    @endphp

    <section id="home" data-landing-hero aria-labelledby="hero-title" class="relative isolate -mt-[calc(4.5rem+1px)] overflow-hidden bg-[#041923] text-white">
        <div aria-hidden="true" class="reef-backdrop pointer-events-none absolute -inset-y-12 inset-x-0 -z-20 lg:inset-y-0">
            <picture>
                <source media="(max-width: 639px)" srcset="{{ asset('reef-pexels-hero-small.webp') }}">
                <img src="{{ asset('reef-pexels-hero.webp') }}" alt="" width="1600" height="900" fetchpriority="high" class="absolute inset-0 size-full object-cover object-center">
            </picture>
            <video id="reef-background-video" data-reef-video muted loop playsinline preload="none" tabindex="-1" class="reef-video absolute inset-0 size-full object-cover object-center"></video>
            <template data-reef-sources>
                <source src="{{ asset('reef-pexels-loop.webm') }}" type="video/webm; codecs=vp9">
                <source src="{{ asset('reef-pexels-motion.mp4') }}" type="video/mp4">
            </template>
        </div>
        <div aria-hidden="true" class="reef-light pointer-events-none absolute inset-0 -z-20 lg:hidden"></div>
        <div aria-hidden="true" class="reef-scrim pointer-events-none absolute inset-0 -z-10 bg-linear-to-r from-[#041923]/80 via-[#041923]/36 to-transparent"></div>
        <div aria-hidden="true" class="reef-vignette pointer-events-none absolute inset-0 -z-10 bg-linear-to-t from-[#041923]/68 from-3% via-transparent to-[#041923]/30"></div>
        <div aria-hidden="true" class="reef-particles pointer-events-none absolute inset-0 -z-10 lg:hidden"></div>

        <div class="reef-shell reef-hero-frame relative mx-auto flex min-h-[min(48rem,100svh)] max-w-7xl flex-col justify-center gap-8 px-5 pt-28 pb-24 sm:px-8 sm:pt-36 lg:px-12 lg:pb-32">
            <div class="reef-hero-copy flex max-w-3xl flex-col items-start gap-5 sm:gap-7">
                <p class="reef-hero-tagline flex items-center gap-3 text-xs font-semibold tracking-[0.18em] text-teal-200 uppercase">
                    <span aria-hidden="true" class="h-px w-6 shrink-0 bg-teal-300 sm:w-8"></span>
                    Computer vision for reef research
                </p>
                <h1 id="hero-title" class="reef-hero-title text-[clamp(2.3rem,0.9rem_+_5.8vw,6.3rem)] leading-[1.03] font-semibold tracking-[-0.052em] text-balance"><span class="reef-title-mask"><span>Discover Beneath</span></span> <span class="reef-title-mask block text-teal-200"><span>the Surface.</span></span></h1>
                <p class="reef-hero-description max-w-xl text-base leading-relaxed text-pretty text-slate-100 sm:text-lg">FishTrack uses computer vision to monitor fish populations around artificial coral reefs, helping researchers identify supported species and estimate abundance from underwater footage.</p>
                <div class="reef-hero-actions flex flex-wrap gap-3">
                    <a href="{{ $accessUrl }}" class="reef-action group inline-flex min-h-12 items-center gap-2 rounded-lg bg-teal-200 px-5 text-sm font-semibold text-teal-950 hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-teal-200">
                        Access Dashboard
                        @include('layouts.partials.landing-icon', ['icon' => 'arrow', 'iconClasses' => 'reef-action-icon size-4'])
                    </a>
                    <a href="#about" class="reef-action inline-flex min-h-12 items-center rounded-lg border border-white/45 bg-[#041923]/65 px-5 text-sm font-semibold text-white hover:border-teal-200/70 hover:bg-[#12373e] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-teal-200">Explore FishTrack</a>
                </div>
            </div>

            <div class="reef-hero-footer flex flex-wrap items-center gap-x-4 gap-y-2 lg:absolute lg:inset-x-0 lg:justify-between">
                <p class="reef-site-badge flex w-fit max-w-full flex-col gap-1 px-3 py-2 text-xs font-medium text-white lg:order-last lg:ml-auto">
                    <span class="flex items-center gap-3 text-[0.625rem] leading-none font-semibold tracking-[0.16em] text-teal-200 uppercase">
                        <span aria-hidden="true" class="h-px w-6 shrink-0 bg-teal-300 sm:w-8 lg:w-10"></span>
                        Research site
                    </span>
                    <span class="break-words"><span class="sr-only">FishTrack study area.</span> Pujada Bay, Mati City, Davao Oriental</span>
                </p>
                <button type="button" data-reef-motion hidden aria-controls="reef-background-video" aria-label="Pause background video" class="reef-motion-control inline-flex min-h-11 min-w-30 cursor-pointer items-center justify-center gap-2 rounded-lg border border-white/25 bg-[#041923]/65 px-3 text-xs font-semibold text-slate-100 hover:border-teal-200/70 hover:bg-[#041923]/90 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-teal-200">
                    <span data-reef-motion-icon="pause" aria-hidden="true">
                        @include('layouts.partials.landing-icon', ['icon' => 'pause', 'iconClasses' => 'size-3.5 fill-current'])
                    </span>
                    <span data-reef-motion-icon="play" aria-hidden="true" hidden>
                        @include('layouts.partials.landing-icon', ['icon' => 'play', 'iconClasses' => 'size-3.5 fill-current'])
                    </span>
                    <span data-reef-motion-label>Pause video</span>
                </button>
            </div>

            <a href="#about" class="reef-scroll-link absolute inset-x-0 bottom-11 mx-auto flex min-h-11 w-fit items-center gap-2 rounded-md px-3 text-xs font-semibold tracking-wide text-slate-100 hover:text-teal-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-200 sm:bottom-14">
                Scroll to explore
                <span class="reef-scroll-arrow inline-flex">
                    @include('layouts.partials.landing-icon', ['icon' => 'arrow', 'iconClasses' => 'size-4 rotate-90'])
                </span>
            </a>
        </div>
    </section>

    <section id="about" aria-labelledby="about-title" class="border-b border-teal-950/10 bg-[#f3f9f8]">
        <div data-landing-reveal class="reef-shell mx-auto grid max-w-7xl gap-7 px-5 py-16 sm:px-8 sm:py-24 lg:grid-cols-2 lg:items-center lg:gap-18 lg:px-12">
            <div class="flex flex-col gap-3">
                <p class="text-xs font-semibold tracking-[0.16em] text-lagoon-800 uppercase">About FishTrack</p>
                <h2 id="about-title" class="max-w-xl text-3xl leading-tight font-semibold tracking-tight text-[#08252d] sm:text-5xl">A clearer view of reef life.</h2>
            </div>
            <div class="flex max-w-xl flex-col gap-4 border-l border-teal-600/35 pl-5 text-base leading-7 text-slate-700 sm:pl-7 sm:text-lg sm:leading-8">
                <p>FishTrack helps researchers and authorized personnel observe fish around artificial coral reefs. It brings underwater footage, model-assisted detection and survey records into one workspace.</p>
                <p>Developed for monitoring in Pujada Bay, the system supports marine research and biodiversity assessment by making video observations easier to review and compare.</p>
            </div>
        </div>
    </section>

    <section id="features" aria-labelledby="features-title" class="bg-white">
        <div class="reef-shell mx-auto grid max-w-7xl gap-10 px-5 py-16 sm:px-8 sm:py-24 lg:grid-cols-[0.72fr_1.28fr] lg:gap-12 lg:px-12">
            <div data-landing-reveal class="flex max-w-sm flex-col gap-4">
                <p class="text-xs font-semibold tracking-[0.16em] text-lagoon-800 uppercase">Core features</p>
                <h2 id="features-title" class="text-3xl leading-tight font-semibold tracking-tight text-[#08252d] sm:text-5xl">From field footage to findings.</h2>
                <p class="text-base leading-7 text-slate-700">Tools for organizing surveys, checking model outputs and documenting what the camera captured.</p>
                <a href="#preview" class="inline-flex min-h-11 w-fit items-center gap-2 text-sm font-semibold text-lagoon-800 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-lagoon-700">
                    View the system preview
                    @include('layouts.partials.landing-icon', ['icon' => 'arrow', 'iconClasses' => 'size-4'])
                </a>
            </div>
            <ul class="grid gap-3 sm:grid-cols-2">
                @foreach ($features as [$icon, $title, $description])
                    <li data-landing-reveal class="group flex min-w-0 items-start gap-4 rounded-2xl border border-[#dbe9e7] bg-[#f8fcfb] p-5 hover:border-teal-700/45 motion-safe:transition-colors">
                        <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-[#e5f4f1] text-lagoon-800 group-hover:bg-[#d9efe9] motion-safe:transition-colors">
                            @include('layouts.partials.landing-icon', ['icon' => $icon, 'iconClasses' => 'size-5'])
                        </span>
                        <div class="flex flex-col gap-1.5">
                            <h3 class="text-base leading-snug font-semibold text-[#08252d]">{{ $title }}</h3>
                            <p class="text-sm leading-6 text-slate-600">{{ $description }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section id="workflow" aria-labelledby="workflow-title" class="bg-linear-to-br from-[#041923] to-[#0b393e] text-white">
        <div class="reef-shell mx-auto flex max-w-7xl flex-col gap-10 px-5 py-16 sm:px-8 sm:py-24 lg:px-12">
            <div data-landing-reveal class="flex flex-col gap-3">
                <p class="text-xs font-semibold tracking-[0.16em] text-teal-200 uppercase">How it works</p>
                <h2 id="workflow-title" class="text-3xl leading-tight font-semibold tracking-tight sm:text-5xl">From recording to report.</h2>
            </div>
            <ol class="relative grid gap-y-7 before:pointer-events-none before:absolute before:top-5 before:bottom-16 before:left-5 before:w-px before:bg-teal-200/35 lg:grid-cols-4 lg:gap-8 lg:before:inset-x-5 lg:before:bottom-auto lg:before:h-px lg:before:w-auto">
                @foreach ($steps as [$title, $description])
                    <li class="relative grid grid-cols-[2.5rem_1fr] items-start gap-4 lg:flex lg:flex-col lg:gap-5">
                        <span aria-hidden="true" class="grid size-10 place-items-center rounded-full border border-teal-200/60 bg-[#10363f] text-sm font-semibold text-teal-100">{{ $loop->iteration }}</span>
                        <div data-landing-reveal class="flex flex-col gap-2 pt-1 lg:pt-0">
                            <h3 class="text-lg leading-snug font-semibold">{{ $title }}</h3>
                            <p class="text-sm leading-6 text-slate-200">{{ $description }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    @include('layouts.partials.landing-preview', ['previewPhoto' => $previewPhoto])

    <section id="species" aria-labelledby="species-title" class="border-y border-teal-950/10 bg-white">
        <div class="reef-shell mx-auto flex max-w-7xl flex-col gap-8 px-5 py-16 sm:px-8 sm:py-24 lg:px-12">
            <div data-landing-reveal class="flex flex-col gap-3">
                <p class="text-xs font-semibold tracking-[0.16em] text-lagoon-800 uppercase">Species identification</p>
                <h2 id="species-title" class="text-3xl leading-tight font-semibold tracking-tight text-[#08252d] sm:text-5xl">Fish the model recognizes.</h2>
                <p class="max-w-xl text-base leading-7 text-slate-700">Species the currently loaded FishTrack model can identify.</p>
            </div>
            @if ($supportedClasses->isNotEmpty())
                <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                    @foreach ($supportedClasses as $modelClass)
                        @php
                            $species = $modelClass['species'];
                            $photoSlug = Str::slug($modelClass['name']);
                            $photo = $speciesPhotos[$photoSlug] ?? null;
                            $scientificName = $photo['scientific_name'] ?? $species->scientific_name;
                        @endphp
                        <li data-landing-reveal class="group flex flex-col overflow-hidden rounded-2xl border border-[#dbe9e7] bg-[#f8fcfb]">
                            @if ($photo)
                                <div class="aspect-16/10 overflow-hidden bg-[#12373e]">
                                    <img src="{{ asset($photoSlug === 'blue-barred-parrotfish' ? 'reef-parrotfish.webp' : 'model-species/'.$photoSlug.'.jpg') }}" alt="Reference photo of {{ $species->name }}" loading="lazy" decoding="async" class="size-full object-cover motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:scale-105">
                                </div>
                            @endif
                            <div class="flex flex-1 flex-col gap-3 p-5">
                                <div class="grid gap-1">
                                    <h3 class="text-xl font-semibold tracking-tight text-[#08252d]">{{ $species->name }}</h3>
                                    @if ($scientificName)
                                        <p class="text-sm text-lagoon-800 italic">{{ $scientificName }}</p>
                                    @endif
                                </div>
                                @if ($species->description)
                                    <p class="text-sm leading-6 text-slate-700">{{ $species->description }}</p>
                                @endif
                                @if ($photo)
                                    <p class="mt-auto pt-2 text-xs leading-5 text-slate-600">
                                        Photo by <a href="{{ $photo['source_url'] }}" class="underline underline-offset-2 hover:text-lagoon-800">{{ $photo['author'] }}</a> ·
                                        @if ($photo['license_url'])
                                            <a href="{{ $photo['license_url'] }}" class="underline underline-offset-2 hover:text-lagoon-800">{{ $photo['license'] }}</a>
                                        @else
                                            {{ $photo['license'] }}
                                        @endif
                                    </p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-slate-600">The model’s species list is currently unavailable.</p>
            @endif
        </div>
    </section>

    <section id="research" aria-labelledby="research-title" class="bg-[#f3f9f8]">
        <div class="reef-shell mx-auto grid max-w-7xl items-center gap-8 px-5 py-16 sm:px-8 sm:py-24 lg:grid-cols-2 lg:gap-14 lg:px-12">
            <img data-landing-reveal src="{{ asset('reef-hero.webp') }}" alt="Artificial reef structures beneath the surface" width="1920" height="640" loading="lazy" decoding="async" class="aspect-4/3 w-full rounded-3xl bg-[#0b393e] object-cover object-[73%_center]">
            <div data-landing-reveal class="flex flex-col gap-5">
                <p class="text-xs font-semibold tracking-[0.16em] text-lagoon-800 uppercase">Research and conservation</p>
                <h2 id="research-title" class="text-3xl leading-tight font-semibold tracking-tight text-[#08252d] sm:text-5xl">Evidence for better reef monitoring.</h2>
                <p class="text-base leading-7 text-slate-700">FishTrack helps researchers document fish observations around artificial reefs and review biodiversity measures across comparable surveys. Those records can inform marine research and conservation planning in Mati City.</p>
                <aside aria-label="Monitoring scope" class="grid gap-2 rounded-r-xl border-l-2 border-lagoon-700 bg-white p-4 sm:p-5">
                    <p class="text-sm font-semibold text-[#08252d]">Monitoring scope</p>
                    <p class="text-sm leading-6 text-slate-700">FishTrack monitors fish visible within the camera’s field of view and does not estimate the entire reef population. Camera coverage, visibility and survey effort affect what can be observed.</p>
                </aside>
            </div>
        </div>
    </section>

    <section aria-labelledby="access-title" class="bg-linear-to-br from-[#10484e] to-[#08252d] text-white">
        <div data-landing-reveal class="reef-shell mx-auto flex max-w-7xl flex-col items-start justify-between gap-6 px-5 py-12 sm:px-8 lg:flex-row lg:items-center lg:px-12 lg:py-16">
            <div class="flex flex-col gap-3">
                <h2 id="access-title" class="text-3xl leading-tight font-semibold tracking-tight sm:text-5xl">Better Monitoring. Deeper Understanding.</h2>
                <p class="text-base leading-7 text-slate-100">Access the FishTrack workspace with an authorized account.</p>
            </div>
            <a href="{{ $accessUrl }}" class="reef-action inline-flex min-h-12 shrink-0 items-center gap-2 rounded-lg bg-teal-200 px-5 text-sm font-semibold text-teal-950 hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-teal-200">
                @auth Open the workspace @else Log in to FishTrack @endauth
                @include('layouts.partials.landing-icon', ['icon' => 'arrow', 'iconClasses' => 'reef-action-icon size-4'])
            </a>
        </div>
    </section>
@endsection
