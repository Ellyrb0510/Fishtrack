<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f8fafc">

        <title>Sign in | FishTrack</title>
        <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        <a href="#login-form" class="sr-only z-50 rounded-lg bg-white px-4 py-3 text-sm font-semibold text-ocean-950 shadow-lg focus:not-sr-only focus:fixed focus:left-4 focus:top-4">
            Skip to sign in
        </a>

        <main class="grid min-h-screen lg:grid-cols-2">
            <section class="relative hidden overflow-hidden bg-cover bg-center px-10 py-12 text-white lg:flex lg:flex-col lg:justify-between xl:px-16" style="background-image: url('/login-banner.png');">
                <div class="absolute inset-0 bg-linear-to-b from-ocean-950/90 via-cyan-950/85 via-60% to-lagoon-800/50"></div>

                <div class="relative z-10 flex items-center gap-3">
                    @include('layouts.partials.brand-mark', ['logoClasses' => 'size-12 rounded-2xl'])
                    <span class="flex flex-col gap-0.5">
                        <span class="text-lg font-bold tracking-tight">FishTrack</span>
                        <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-cyan-100/75">Reef monitoring</span>
                    </span>
                </div>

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
                <div class="mx-auto flex w-full max-w-md flex-col gap-8">
                    <a href="{{ route('login') }}" class="flex w-fit items-center gap-3 lg:hidden">
                        @include('layouts.partials.brand-mark', ['logoClasses' => 'size-11 rounded-2xl'])
                        <span class="text-lg font-bold tracking-tight text-slate-900">FishTrack</span>
                    </a>

                    <div class="flex flex-col gap-2">
                        <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-lagoon-700">Research workspace</p>
                        <h2 class="text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">Sign in to your account</h2>
                        <p class="text-sm leading-6 text-slate-500">Use your FishTrack account to continue to the monitoring workspace.</p>
                    </div>

                    <form id="login-form" method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
                        @csrf

                        <div class="flex flex-col gap-2">
                            <label for="email" class="text-sm font-semibold text-slate-700">Email address</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" class="h-12 w-full rounded-xl border bg-white px-4 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:ring-4 {{ $errors->has('email') ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-100' : 'border-slate-200 focus:border-teal-500 focus:ring-teal-100' }}" placeholder="name@example.com">
                            @error('email')
                                <p class="text-sm font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="password" class="text-sm font-semibold text-slate-700">Password</label>
                            <div class="relative">
                                <input id="password" name="password" type="password" autocomplete="current-password" required aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:ring-4 focus:ring-teal-100 data-[visibility-toggle]:pe-14 data-[visibility-toggle]:[&::-ms-reveal]:hidden" placeholder="Enter your password">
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
                                <p class="text-sm font-medium text-rose-700">{{ $message }}</p>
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

                        <button type="submit" class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-lagoon-800 px-5 text-sm font-semibold text-white shadow-lg shadow-teal-900/10 transition hover:bg-lagoon-700 focus:outline-none focus:ring-4 focus:ring-teal-100">
                            Sign in
                            <svg viewBox="0 0 20 20" class="h-4 w-4" fill="none" aria-hidden="true">
                                <path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                    </form>

                    <p class="border-t border-slate-200 pt-5 text-xs leading-5 text-slate-500">Access is limited to authorized researchers and admins. Contact your system administrator if you need an account.</p>
                </div>
            </section>
        </main>
    </body>
</html>
