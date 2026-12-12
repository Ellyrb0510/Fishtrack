<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f8fafc">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Dashboard') | FishTrack</title>
        <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-slate-50 font-sans text-slate-900 antialiased">
        @php($homeRoute = auth()->user()?->isAdministrator() ? 'admin.dashboard' : 'dashboard')

        <a href="#main-content" class="sr-only z-50 rounded-lg bg-white px-4 py-3 text-sm font-semibold text-ocean-950 shadow-lg focus:not-sr-only focus:fixed focus:left-4 focus:top-4">
            Skip to content
        </a>

        <div>
            <aside data-print-hide class="fixed inset-y-0 left-0 z-40 hidden w-72 flex-col border-r border-slate-200 bg-white lg:flex">
                <a href="{{ route($homeRoute) }}" aria-label="FishTrack home" class="flex h-20 shrink-0 items-center gap-3 border-b border-slate-100 px-6">
                    @include('layouts.partials.brand-mark', ['logoClasses' => 'size-11 rounded-2xl'])
                    <span class="flex flex-col gap-0.5">
                        <span class="text-lg font-bold tracking-tight text-slate-900">FishTrack</span>
                        <span class="text-[11px] font-medium uppercase tracking-[0.16em] text-slate-500">Reef monitoring</span>
                    </span>
                </a>

                <div class="min-h-0 flex-1 overflow-y-auto px-4 py-7">
                    @include('layouts.partials.navigation')
                </div>

                <div class="mx-4 mb-4 flex shrink-0 flex-col gap-3 rounded-2xl bg-linear-to-br from-ocean-950 to-lagoon-800 p-4 shadow-sm shadow-ocean-950/15">
                    <div class="flex flex-col gap-1">
                        <p class="text-sm font-bold tracking-widest text-white">FISHTRACK</p>
                        <p class="text-xs leading-5 text-teal-50">Marine Biodiversity Monitoring</p>
                    </div>
                    <p class="border-t border-white/20 pt-2.5 text-xs font-medium text-teal-100">Pujada Bay · Mati City</p>
                </div>
            </aside>

            <div class="flex min-h-dvh flex-col lg:pl-72">
                <header data-print-hide class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 backdrop-blur">
                    <div class="mx-auto flex h-20 max-w-[1480px] items-center justify-between gap-5 px-4 sm:px-6 lg:px-10">
                        <div class="flex min-w-0 items-center gap-3">
                            <a href="{{ route($homeRoute) }}" aria-label="FishTrack home" class="shrink-0 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700 lg:hidden">
                                @include('layouts.partials.brand-mark', ['logoClasses' => 'size-10 rounded-xl'])
                            </a>
                            <div class="flex min-w-0 flex-col gap-0.5">
                                <p class="truncate text-[10px] font-semibold uppercase tracking-[0.16em] text-lagoon-700 sm:text-[11px]">FishTrack · Pujada Bay</p>
                                <h1 class="truncate text-lg font-semibold tracking-tight text-slate-900">@yield('page-heading', 'Overview')</h1>
                            </div>
                        </div>

                        <div class="relative flex shrink-0 items-center gap-3">
                            @auth
                                <div class="flex items-center gap-3">
                                    <button type="button" id="notification-bell" class="relative rounded-xl border border-slate-200 bg-white p-2.5 text-slate-600 transition-colors hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900" aria-label="Notifications" aria-controls="notification-dropdown" aria-expanded="false">
                                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true">
                                            <path d="M12 3a6 6 0 0 0-6 6c0 3.6-1.4 5.6-2.4 6.5-.2.2-.3.5-.3.8 0 .6.5 1 1.1 1h14.2c.6 0 1.1-.4 1.1-1 0-.3-.1-.6-.3-.8-1-.9-2.4-2.9-2.4-6.5a6 6 0 0 0-6-6Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                            <path d="M10 20a2 2 0 1 0 4 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        <span id="notification-count" class="absolute -right-1 -top-1 hidden h-4 w-4 rounded-full bg-red-500 text-[10px] font-bold text-white">0</span>
                                    </button>
                                    @include('layouts.partials.notification-dropdown')
                                    <details data-workspace-menu name="workspace-menu" class="group relative hidden lg:block">
                                        <summary class="flex cursor-pointer list-none items-center gap-2 rounded-2xl border border-transparent px-2 py-1.5 transition-colors hover:border-slate-200 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700 [&::-webkit-details-marker]:hidden">
                                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full {{ auth()->user()->isAdministrator() ? 'bg-purple-100 text-purple-700' : 'bg-teal-100 text-teal-700' }}">
                                                @if (auth()->user()->isAdministrator())
                                                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true"><path d="M12 3 19 6v5c0 4.5-2.9 8.1-7 10-4.1-1.9-7-5.5-7-10V6l7-3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" /><path d="m9.2 12 1.8 1.8 3.8-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                                @else
                                                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="3.2" stroke="currentColor" stroke-width="1.7" /><path d="M5.5 20c.7-3.3 3-5 6.5-5s5.8 1.7 6.5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
                                                @endif
                                            </span>
                                            <span class="flex min-w-0 flex-col items-start gap-0.5">
                                                <span class="max-w-32 truncate text-sm font-semibold text-slate-700">{{ auth()->user()->name }}</span>
                                                <span class="text-[10px] font-bold uppercase tracking-wider {{ auth()->user()->isAdministrator() ? 'text-purple-700' : 'text-teal-700' }}">{{ auth()->user()->isAdministrator() ? 'Administrator' : 'Researcher' }}</span>
                                            </span>
                                            <svg viewBox="0 0 20 20" class="h-4 w-4 text-slate-400 group-open:rotate-180 motion-safe:transition-transform" fill="none" aria-hidden="true"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                        </summary>
                                        <div data-workspace-panel class="absolute right-0 top-full z-50 mt-3 w-64 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-slate-900/10">
                                            <div class="border-b border-slate-100 px-3 pb-3 pt-2">
                                                <p class="truncate text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</p>
                                                <p class="mt-0.5 truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                                            </div>
                                            <a href="{{ route('settings.index') }}" class="mt-2 flex items-center rounded-xl px-3 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900">Account settings</a>
                                            <form method="POST" action="{{ route('logout') }}" data-signout-form>
                                                @csrf
                                                <button type="submit" class="w-full rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900">Sign out</button>
                                            </form>
                                        </div>
                                    </details>
                                </div>
                            @endauth

                            <details data-workspace-menu name="workspace-menu" class="group relative lg:hidden">
                                <summary class="flex cursor-pointer list-none items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lagoon-700 [&::-webkit-details-marker]:hidden">
                                    Menu
                                    <svg viewBox="0 0 20 20" class="h-4 w-4 group-open:rotate-180 motion-safe:transition-transform" fill="none" aria-hidden="true">
                                        <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </summary>
                                <div data-workspace-panel class="absolute right-0 top-full z-50 mt-3 max-h-[calc(100dvh-6rem)] w-72 max-w-[calc(100vw-2rem)] overflow-y-auto overscroll-contain rounded-2xl border border-slate-200 bg-white p-3 shadow-xl shadow-slate-900/10">
                                    @include('layouts.partials.navigation')
                                    @auth
                                        <div class="mt-3 border-t border-slate-100 pt-3">
                                            <div class="flex items-center gap-2 px-3 pb-2">
                                                <p class="truncate text-xs text-slate-500">Signed in as {{ auth()->user()->name }}</p>
                                                @if (auth()->user()->isAdministrator())
                                                    <span class="rounded-full bg-purple-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-purple-700">Admin</span>
                                                @else
                                                    <span class="rounded-full bg-teal-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-teal-700">Researcher</span>
                                                @endif
                                            </div>
                                            @can('administer')
                                                <a href="{{ route('settings.index') }}" class="flex items-center rounded-xl px-3 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900">Account settings</a>
                                            @endcan
                                            <form method="POST" action="{{ route('logout') }}" data-signout-form>
                                                @csrf
                                                <button type="submit" class="w-full rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900">
                                                    Sign out
                                                </button>
                                            </form>
                                        </div>
                                    @endauth
                                </div>
                            </details>
                        </div>
                    </div>
                </header>

                <main id="main-content" data-workspace-content class="mx-auto flex w-full max-w-[1480px] flex-1 flex-col gap-8 px-4 py-6 sm:px-6 sm:py-8 lg:px-10">
                    @yield('content')
                </main>

                <footer data-print-hide class="sticky bottom-0 z-20 border-t border-slate-200 bg-white">
                    <div class="mx-auto flex w-full max-w-[1480px] flex-col gap-1 px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] text-xs text-slate-600 sm:flex-row sm:items-center sm:justify-between sm:gap-4 sm:px-6 lg:px-10">
                        <span>FishTrack · Reef monitoring workspace</span>
                        <span>Pujada Bay, Mati City, Davao Oriental</span>
                    </div>
                </footer>
            </div>
        </div>

        <dialog id="signout-dialog" class="fixed inset-0 m-auto w-11/12 max-w-sm rounded-3xl bg-white shadow-2xl shadow-slate-950/20 backdrop:bg-slate-950/40 backdrop:backdrop-blur-sm" aria-labelledby="signout-dialog-title" aria-describedby="signout-dialog-description">
            <div class="p-6">
                <div class="flex flex-col items-center gap-4 text-center">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-amber-50 text-amber-600">
                        <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" aria-hidden="true">
                            <path d="M12 8v4m0 4h.01M10.3 4.8 3.8 16a2 2 0 0 0 1.7 3h13a2 2 0 0 0 1.7-3L13.7 4.8a2 2 0 0 0-3.4 0Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                    <div>
                        <h2 id="signout-dialog-title" class="text-lg font-semibold text-slate-900">Sign out of FishTrack?</h2>
                        <p id="signout-dialog-description" class="mt-1 text-sm leading-6 text-slate-500">You will need to sign in again to access your monitoring workspace.</p>
                    </div>
                </div>
                <div class="mt-6 flex flex-col gap-2">
                    <button type="button" id="confirm-signout" class="min-h-11 rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900">Yes, sign out</button>
                    <button type="button" id="cancel-signout" autofocus class="min-h-11 rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-600">Cancel</button>
                </div>
            </div>
        </dialog>
    </body>
</html>
