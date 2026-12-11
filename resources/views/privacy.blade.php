@extends('layouts.public')

@section('title', 'Privacy Policy')
@section('description', 'Learn how FishTrack handles account information and underwater survey records.')

@section('content')
    <article class="mx-auto flex max-w-3xl flex-col gap-9 px-5 py-14 sm:px-8 sm:py-20">
        <header class="flex flex-col gap-4">
            <a href="{{ route('landing') }}" class="w-fit text-sm font-semibold text-lagoon-800 underline underline-offset-4">&larr; Back to FishTrack</a>
            <h1 class="text-4xl font-semibold tracking-tight text-slate-950 sm:text-5xl">Privacy Policy</h1>
            <p class="text-base leading-7 text-slate-700">This page describes the information FishTrack uses to provide its reef monitoring workspace.</p>
        </header>

        <section class="grid gap-2" aria-labelledby="privacy-accounts">
            <h2 id="privacy-accounts" class="text-xl font-semibold text-slate-950">Accounts and sessions</h2>
            <p class="leading-7 text-slate-700">FishTrack uses account details such as your name and email address to identify your account and control access. Session cookies help the application recognize your browser during use. Selecting Remember me lets the application remember your sign-in on that browser.</p>
        </section>

        <section class="grid gap-2" aria-labelledby="privacy-surveys">
            <h2 id="privacy-surveys" class="text-xl font-semibold text-slate-950">Footage and survey records</h2>
            <p class="leading-7 text-slate-700">The workspace stores uploaded videos, survey details and analysis outputs to support monitoring and reporting. FishTrack uses the analysis service configured by the deployment to process footage. Access to the workspace and its records is governed by account permissions.</p>
        </section>

        <section class="grid gap-2" aria-labelledby="privacy-contact">
            <h2 id="privacy-contact" class="text-xl font-semibold text-slate-950">Questions and requests</h2>
            <p class="leading-7 text-slate-700">Contact the system administrator for your FishTrack deployment with questions about account information, survey records or local retention practices.</p>
        </section>
    </article>
@endsection
