<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-pt-20 motion-safe:scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#041923">
        <meta name="description" content="@yield('description', 'FishTrack supports camera-based fish monitoring on artificial coral reefs in Mati City, Davao Oriental.')">
        <title>@yield('title') | FishTrack</title>
        <link rel="icon" type="image/webp" href="{{ asset('fishtrack-mark.webp') }}">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-slate-50 font-sans text-slate-900 antialiased">
        @php
            $isLanding = request()->routeIs('landing');
            $user = auth()->user();
            $accessUrl ??= route($user ? ($user->isAdministrator() ? 'admin.dashboard' : 'dashboard') : 'login');
            $navigation = [
                'home' => 'Home',
                'about' => 'About',
                'features' => 'Features',
                'workflow' => 'How It Works',
                'research' => 'Research',
                'contact' => 'Contact',
            ];
            $navigationBaseUrl = $isLanding ? '' : route('landing');
        @endphp

        <a href="#main-content" class="sr-only z-50 rounded-lg bg-white px-4 py-3 text-sm font-semibold text-ocean-950 shadow-lg focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Skip to content</a>

        <header data-public-header @if ($isLanding) data-reef-header @else data-scrolled @endif class="sticky top-0 z-40 border-b border-white/15 bg-[#041923]/25 text-white backdrop-blur-sm data-scrolled:bg-[#041923] motion-safe:transition-colors">
            <div class="relative mx-auto flex h-[4.5rem] max-w-7xl items-center justify-between gap-6 px-5 sm:px-8 lg:px-12 @if ($isLanding) reef-shell @endif">
                <a href="{{ route('landing') }}" class="inline-flex shrink-0 items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-teal-200">
                    @include('layouts.partials.brand-mark', ['logoClasses' => 'size-9 rounded-lg', 'logoAsset' => 'fishtrack-mark.webp'])
                    <span class="text-xl font-semibold tracking-tight">FishTrack</span>
                </a>

                <nav aria-label="Primary" class="hidden items-center gap-6 lg:flex xl:gap-8">
                    @foreach ($navigation as $anchor => $label)
                        <a href="{{ $navigationBaseUrl }}#{{ $anchor }}" data-public-section="{{ $anchor }}" @if ($isLanding && $loop->first) aria-current="location" @endif class="reef-nav-link relative rounded-sm py-2 text-sm font-medium text-slate-100 hover:text-teal-200 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-teal-200 aria-[current=location]:text-teal-200">{{ $label }}</a>
                    @endforeach
                </nav>

                <div class="flex items-center gap-3">
                    <a href="{{ $accessUrl }}" class="reef-action inline-flex min-h-11 items-center gap-2 rounded-lg border border-white/40 bg-[#041923]/60 px-3.5 text-sm font-semibold text-white hover:border-teal-200 hover:bg-[#12373e] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-teal-200 sm:px-4">
                        @auth Dashboard @else {{ $isLanding ? 'Sign up' : 'Login' }} @endauth
                        @include('layouts.partials.landing-icon', ['icon' => 'arrow', 'iconClasses' => 'reef-action-icon hidden size-4 text-teal-200 sm:block'])
                    </a>

                    <details data-public-menu class="group lg:hidden">
                        <summary class="grid size-11 cursor-pointer list-none place-items-center rounded-lg border border-white/40 bg-[#041923]/60 text-white hover:bg-[#12373e] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-teal-200 [&::-webkit-details-marker]:hidden">
                            <span class="sr-only">Navigation menu</span>
                            <span aria-hidden="true" class="flex w-4 flex-col gap-1 group-open:hidden">
                                <span class="h-px bg-current"></span>
                                <span class="h-px bg-current"></span>
                                <span class="h-px bg-current"></span>
                            </span>
                            <span aria-hidden="true" class="hidden text-2xl leading-none group-open:inline">&times;</span>
                        </summary>
                        <nav aria-label="Mobile" class="absolute right-5 left-5 top-full mt-2 grid max-h-[calc(100dvh-6rem)] gap-1 overflow-y-auto rounded-xl border border-white/20 bg-[#041923] p-3 shadow-xl shadow-black/30 sm:right-8 sm:left-auto sm:w-72">
                            @foreach ($navigation as $anchor => $label)
                                <a href="{{ $navigationBaseUrl }}#{{ $anchor }}" data-public-section="{{ $anchor }}" @if ($isLanding && $loop->first) aria-current="location" @endif class="flex min-h-11 items-center rounded-lg border-l-2 border-transparent px-3 text-sm font-medium text-white hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-teal-200 aria-[current=location]:border-teal-200 aria-[current=location]:bg-white/10 aria-[current=location]:text-teal-200">{{ $label }}</a>
                            @endforeach
                        </nav>
                    </details>
                </div>
            </div>
        </header>

        <main id="main-content" tabindex="-1">
            @yield('content')
        </main>

        <footer id="contact" class="bg-[#041923] text-white">
            <div class="mx-auto max-w-7xl px-5 pt-14 pb-6 sm:px-8 lg:px-12 @if ($isLanding) reef-shell @endif">
                <div class="grid gap-10 pb-12 sm:grid-cols-2 lg:grid-cols-[1.25fr_0.8fr_1fr_1fr]">
                    <div class="flex flex-col items-start gap-4">
                        <a href="{{ route('landing') }}" class="inline-flex items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-teal-200">
                            @include('layouts.partials.brand-mark', ['logoClasses' => 'size-9 rounded-lg', 'logoAsset' => 'fishtrack-mark.webp'])
                            <span class="text-xl font-semibold tracking-tight">FishTrack</span>
                        </a>
                        <p class="max-w-xs text-sm leading-6 text-slate-300">A computer vision workspace for monitoring fish in underwater reef footage.</p>
                    </div>

                    <nav aria-label="Footer" class="flex flex-col gap-3 text-sm">
                        <h2 class="font-semibold text-white">Explore</h2>
                        <ul class="grid gap-2 text-slate-300">
                            @foreach ($navigation as $anchor => $label)
                                <li><a class="hover:text-teal-200 hover:underline focus-visible:outline-2 focus-visible:outline-teal-200" href="{{ $navigationBaseUrl }}#{{ $anchor }}">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </nav>

                    <div class="flex flex-col gap-3 text-sm">
                        <h2 class="font-semibold text-white">Research project</h2>
                        <p class="leading-6 text-slate-300">Artificial coral reef monitoring in Pujada Bay, Barangay Bobon, Mati City, Davao Oriental.</p>
                        @if ($isLanding)
                            <p class="text-xs leading-5 text-slate-300">
                                Background footage of colorful tropical fish over a coral reef. <a href="https://www.pexels.com/video/colorful-tropical-fish-swimming-by-a-coral-reef-14920045/" class="underline underline-offset-2 hover:text-teal-200">Adrien Jacta / Pexels</a>.
                                Trimmed, looped, recompressed and muted. <a href="https://www.pexels.com/license/" class="underline underline-offset-2 hover:text-teal-200">Pexels License</a>.
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-col gap-3 text-sm">
                        <h2 class="font-semibold text-white">Contact</h2>
                        <p class="leading-6 text-slate-300">For account access or workspace support, contact your FishTrack system administrator.</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-white/15 pt-5 text-sm text-slate-300">
                    <p>&copy; {{ now()->year }} FishTrack</p>
                    <a href="{{ route('privacy') }}" class="rounded-sm underline decoration-white/30 underline-offset-4 hover:text-teal-200 focus-visible:outline-2 focus-visible:outline-teal-200">Privacy Policy</a>
                </div>
            </div>
        </footer>
    </body>
</html>
