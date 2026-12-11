<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#041923">

        <title>Sign in | FishTrack</title>
        <link rel="icon" type="image/webp" href="{{ asset('fishtrack-mark.webp') }}">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="login-page min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        <a href="#login-form" class="sr-only z-50 rounded-lg bg-white px-4 py-3 text-sm font-semibold text-ocean-950 shadow-lg focus:not-sr-only focus:fixed focus:left-4 focus:top-4">
            Skip to sign in
        </a>

        <main class="grid min-h-screen lg:grid-cols-2">
            <section class="relative hidden overflow-hidden bg-[#041923] px-10 py-12 text-white lg:flex lg:flex-col lg:justify-between xl:px-16">
                <div aria-hidden="true" class="login-background-image absolute inset-0 bg-cover bg-center" style="background-image: url('{{ asset('login-banner.png') }}');"></div>
                <div aria-hidden="true" class="login-background-overlay absolute inset-0"></div>

                <a href="{{ route('landing') }}" class="relative z-10 flex w-fit items-center gap-3 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-teal-200">
                    @include('layouts.partials.brand-mark', ['logoClasses' => 'size-12 rounded-2xl', 'logoAsset' => 'fishtrack-mark.webp'])
                    <span class="flex flex-col gap-0.5">
                        <span class="text-lg font-bold tracking-tight">FishTrack</span>
                        <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-cyan-100/75">Reef monitoring</span>
                    </span>
                </a>

                <div class="relative z-10 flex max-w-xl flex-col gap-5 py-12">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-teal-200">PUJADA BAY - MATI CITY</p>
                    <h1 class="text-4xl font-semibold leading-tight tracking-tight xl:text-5xl">A clearer view of reef life.</h1>
                    <p class="max-w-lg text-sm leading-7 text-cyan-50/80 xl:text-base">
                        Sign in to manage underwater surveys and review fish abundance and biodiversity monitoring.
                    </p>
                </div>

                <p class="relative z-10 text-xs text-cyan-50/60">Artificial coral reefs · Barangay Bobon</p>
            </section>

            <section class="flex min-h-screen flex-col justify-center px-4 py-10 sm:px-8 lg:px-12 xl:px-20">
                <div data-login-panel class="mx-auto flex w-full max-w-md flex-col gap-8">
                    <a href="{{ route('landing') }}" class="flex w-fit items-center gap-3 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-teal-700 lg:hidden">
                        @include('layouts.partials.brand-mark', ['logoClasses' => 'size-11 rounded-2xl', 'logoAsset' => 'fishtrack-mark.webp'])
                        <span class="text-lg font-bold tracking-tight text-slate-900">FishTrack</span>
                    </a>

                    <a href="{{ route('landing') }}" class="inline-flex w-fit items-center gap-2 rounded-md text-sm font-semibold text-lagoon-700 transition hover:text-lagoon-800 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-lagoon-700">
                        @include('layouts.partials.landing-icon', ['icon' => 'arrow-left', 'iconClasses' => 'size-4'])
                        Back to Home
                    </a>

                    <div class="flex flex-col gap-2">
                        <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-lagoon-700">Research workspace</p>
                        <h2 class="text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">Sign in to your account</h2>
                        <p class="text-sm leading-6 text-slate-500">Use your FishTrack account to continue to the monitoring workspace.</p>
                    </div>

                    @if ($errors->any())
                        <div role="alert" aria-live="assertive" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                            <p class="font-semibold">Sign-in needs your attention.</p>
                            <p class="mt-1 leading-6">Check the highlighted fields and try again.</p>
                        </div>
                    @endif

                    <form id="login-form" data-login-form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
                        @csrf

                        <div class="flex flex-col gap-2">
                            <label for="email" class="text-sm font-semibold text-slate-700">Email address</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @if ($errors->has('email')) aria-describedby="email-error" @endif class="h-12 w-full rounded-xl border bg-white px-4 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus-visible:ring-4 {{ $errors->has('email') ? 'border-rose-300 focus-visible:border-rose-400 focus-visible:ring-rose-100' : 'border-slate-200 focus-visible:border-teal-500 focus-visible:ring-teal-100' }}" placeholder="name@example.com">
                            @error('email')
                                <p id="email-error" role="alert" class="text-sm font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="password" class="text-sm font-semibold text-slate-700">Password</label>
                            <div class="relative">
                                <input id="password" name="password" type="password" autocomplete="current-password" required aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" @if ($errors->has('password')) aria-describedby="password-error" @endif class="h-12 w-full rounded-xl border bg-white px-4 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus-visible:ring-4 data-[visibility-toggle]:pe-14 data-[visibility-toggle]:[&::-ms-reveal]:hidden {{ $errors->has('password') ? 'border-rose-300 focus-visible:border-rose-400 focus-visible:ring-rose-100' : 'border-slate-200 focus-visible:border-teal-500 focus-visible:ring-teal-100' }}" placeholder="Enter your password">
                                <button type="button" data-password-toggle aria-controls="password" aria-label="Show password" hidden class="group absolute inset-y-1 end-1 grid w-10 place-items-center rounded-lg text-lagoon-700 hover:bg-lagoon-50 focus-visible:outline-2 focus-visible:outline-lagoon-700">
                                    <svg viewBox="0 0 24 24" class="size-5 group-data-[password-visible]:hidden" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                    <svg viewBox="0 0 24 24" class="hidden size-5 group-data-[password-visible]:block" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M10.7 5.1A11 11 0 0 1 12 5c6.5 0 10 7 10 7s-.5 1-1.4 2.2M6.6 6.6C3.6 8.6 2 12 2 12s3.5 7 10 7c2 0 3.8-.6 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2M3 3l18 18" />
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <p id="password-error" role="alert" class="text-sm font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-center justify-between gap-4">
                            <label for="remember" class="flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                                <input id="remember" name="remember" type="checkbox" value="1" class="h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600">
                                Remember me
                            </label>
                            @if ($registrationAvailable)
                                <a href="{{ route('register') }}" class="text-sm font-semibold text-lagoon-700 underline decoration-lagoon-100 underline-offset-4 transition hover:text-lagoon-800">
                                    Set up first account
                                </a>
                            @endif
                        </div>

                        <button type="submit" data-login-submit class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-lagoon-800 px-5 text-sm font-semibold text-white shadow-lg shadow-teal-900/10 transition hover:bg-lagoon-700 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-teal-100 disabled:cursor-wait disabled:opacity-80 disabled:hover:bg-lagoon-800">
                            <span data-login-submit-label>Sign in</span>
                            <span data-login-spinner hidden aria-hidden="true" class="size-4 rounded-full border-2 border-white/40 border-t-white motion-safe:animate-spin"></span>
                            <svg data-login-submit-arrow viewBox="0 0 20 20" class="h-4 w-4" fill="none" aria-hidden="true">
                                <path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                        <p data-login-status class="sr-only" aria-live="polite"></p>
                    </form>

                    <p class="border-t border-slate-200 pt-5 text-xs leading-5 text-slate-500">Access is limited to authorized researchers and admins. Contact your system administrator if you need an account.</p>
                </div>
            </section>
        </main>
    </body>
</html>
