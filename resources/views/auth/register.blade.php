<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f8fafc">

        <title>Set up account | FishTrack</title>
        <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        <a href="#register-form" class="sr-only z-50 rounded-lg bg-white px-4 py-3 text-sm font-semibold text-ocean-950 shadow-lg focus:not-sr-only focus:fixed focus:left-4 focus:top-4">
            Skip to account setup
        </a>

        <main class="grid min-h-screen lg:grid-cols-2">
            <section class="relative hidden overflow-hidden bg-gradient-to-br from-ocean-950 via-cyan-950 to-lagoon-800 px-10 py-12 text-white lg:flex lg:flex-col lg:justify-between xl:px-16">
                <div class="relative z-10 flex items-center gap-3">
                    @include('layouts.partials.brand-mark', ['logoClasses' => 'size-12 rounded-2xl'])
                    <span class="flex flex-col gap-0.5">
                        <span class="text-lg font-bold tracking-tight">FishTrack</span>
                        <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-cyan-100/75">Reef monitoring</span>
                    </span>
                </div>

                <div class="relative z-10 flex max-w-xl flex-col gap-5 py-12">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-teal-200">First account setup</p>
                    <h1 class="text-4xl font-semibold leading-tight tracking-tight xl:text-5xl">Create your monitoring workspace account.</h1>
                    <p class="max-w-lg text-sm leading-7 text-cyan-50/80 xl:text-base">
                        The initial account is available only during local development and closes after setup.
                    </p>
                </div>

                <div class="pointer-events-none absolute -bottom-40 -right-32 h-[34rem] w-[34rem] rounded-full border border-white/10" aria-hidden="true">
                    <div class="absolute inset-12 rounded-full border border-cyan-100/10"></div>
                    <div class="absolute inset-28 rounded-full border border-teal-100/15"></div>
                    <div class="absolute inset-44 rounded-full bg-cyan-200/10 blur-3xl"></div>
                </div>

                <p class="relative z-10 text-xs text-cyan-50/60">Pujada Bay · Mati City</p>
            </section>

            <section class="flex min-h-screen flex-col justify-center px-4 py-10 sm:px-8 lg:px-12 xl:px-20">
                <div class="mx-auto flex w-full max-w-md flex-col gap-8">
                    <a href="{{ route('login') }}" class="flex w-fit items-center gap-3 lg:hidden">
                        @include('layouts.partials.brand-mark', ['logoClasses' => 'size-11 rounded-2xl'])
                        <span class="text-lg font-bold tracking-tight text-slate-900">FishTrack</span>
                    </a>

                    <div class="flex flex-col gap-2">
                        <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-lagoon-700">Create account</p>
                        <h2 class="text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">Set up FishTrack</h2>
                        <p class="text-sm leading-6 text-slate-500">Choose your name, email, and a password of at least 12 characters.</p>
                    </div>

                    <form id="register-form" method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-4">
                        @csrf

                        <div class="flex flex-col gap-2">
                            <label for="name" class="text-sm font-semibold text-slate-700">Full name</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required autofocus class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:ring-4 focus:ring-teal-100" placeholder="Your name">
                            @error('name')
                                <p class="text-sm font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="email" class="text-sm font-semibold text-slate-700">Email address</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:ring-4 focus:ring-teal-100" placeholder="name@example.com">
                            @error('email')
                                <p class="text-sm font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="password" class="text-sm font-semibold text-slate-700">Password</label>
                            <input id="password" name="password" type="password" autocomplete="new-password" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:ring-4 focus:ring-teal-100" placeholder="At least 12 characters">
                            @error('password')
                                <p class="text-sm font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="password_confirmation" class="text-sm font-semibold text-slate-700">Confirm password</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:ring-4 focus:ring-teal-100" placeholder="Enter the same password again">
                        </div>

                        <button type="submit" class="mt-2 inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-lagoon-800 px-5 text-sm font-semibold text-white shadow-lg shadow-teal-900/10 transition hover:bg-lagoon-700 focus:outline-none focus:ring-4 focus:ring-teal-100">
                            Create account
                            <svg viewBox="0 0 20 20" class="h-4 w-4" fill="none" aria-hidden="true">
                                <path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                    </form>

                    <p class="border-t border-slate-200 pt-5 text-sm text-slate-500">
                        Already have an account?
                        <a href="{{ route('login') }}" class="font-semibold text-lagoon-700 underline decoration-lagoon-100 underline-offset-4 hover:text-lagoon-800">Sign in</a>
                    </p>
                </div>
            </section>
        </main>
    </body>
</html>
