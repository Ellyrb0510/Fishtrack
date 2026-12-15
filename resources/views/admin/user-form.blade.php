@extends('layouts.app')

@section('title', $account->exists ? 'Edit user' : 'Add user')
@section('page-heading', 'Administration')

@section('content')
    @php($editingOwnAccount = $account->exists && $account->is(auth()->user()))

    <div class="flex max-w-2xl flex-col gap-5">
        <a href="{{ route('admin.users.index') }}" class="inline-flex w-fit items-center gap-2 text-sm font-semibold text-lagoon-700 hover:underline">
            <svg viewBox="0 0 20 20" class="size-4" fill="none" aria-hidden="true">
                <path d="M15 10H5m4-4-4 4 4 4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            Back to users
        </a>

        <header>
            <h2 id="user-form-heading" class="text-2xl font-semibold tracking-tight text-slate-950">{{ $account->exists ? 'Edit user' : 'Add user' }}</h2>
            @if (! $account->exists)
                <p class="mt-2 text-sm leading-6 text-slate-600">Create a new account and assign access to FishTrack.</p>
            @endif
        </header>

        <form method="POST" action="{{ $account->exists ? route('admin.users.update', $account) : route('admin.users.store') }}" aria-labelledby="user-form-heading" data-admin-user-form class="grid gap-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            @csrf
            @if ($account->exists)
                @method('PATCH')
            @endif

            @if ($errors->any())
                <ul role="alert" class="list-inside list-disc rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <section class="grid gap-4" aria-labelledby="account-information-heading">
                <div>
                    <h3 id="account-information-heading" class="text-base font-semibold text-slate-900">Account information</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Set the account identity, role, and sign-in access.</p>
                </div>

                <div class="grid gap-4">
                    <label for="name" class="grid gap-1.5 text-sm font-semibold text-slate-800">Full name
                        <input id="name" name="name" value="{{ old('name', $account->name) }}" autocomplete="off" placeholder="Enter full name" required maxlength="255" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" class="min-h-11 rounded-xl border border-slate-300 px-3 font-normal">
                        @error('name')
                            <p class="text-sm font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </label>
                    <label for="email" class="grid gap-1.5 text-sm font-semibold text-slate-800">Email address
                        <input id="email" name="email" type="email" value="{{ old('email', $account->email) }}" autocomplete="off" placeholder="name@example.com" required maxlength="255" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" class="min-h-11 rounded-xl border border-slate-300 px-3 font-normal">
                        @error('email')
                            <p class="text-sm font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </label>
                </div>

                @if ($editingOwnAccount)
                    <input type="hidden" name="role" value="admin">
                    <input type="hidden" name="is_active" value="1">
                    <p class="text-sm leading-6 text-slate-600">Your account is an active administrator. Another administrator can change your role or account status.</p>
                @else
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label for="role" class="grid gap-1.5 text-sm font-semibold text-slate-800">Role
                            <select id="role" name="role" aria-invalid="{{ $errors->has('role') ? 'true' : 'false' }}" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 font-normal">
                                <option value="researcher" @selected(old('role', $account->role) === 'researcher')>Researcher</option>
                                <option value="admin" @selected(old('role', $account->role) === 'admin')>Admin</option>
                            </select>
                            @error('role')
                                <p class="text-sm font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </label>
                        <label for="is_active" class="grid gap-1.5 text-sm font-semibold text-slate-800">Account status
                            <select id="is_active" name="is_active" aria-invalid="{{ $errors->has('is_active') ? 'true' : 'false' }}" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 font-normal">
                                <option value="1" @selected(old('is_active', $account->exists ? $account->is_active : false) == '1')>Active</option>
                                <option value="0" @selected(old('is_active', $account->exists ? $account->is_active : false) == '0')>Inactive</option>
                            </select>
                            @error('is_active')
                                <p class="text-sm font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </label>
                    </div>
                @endif
            </section>

            <section class="grid gap-4 border-t border-slate-100 pt-5" aria-labelledby="account-security-heading">
                <div>
                    <h3 id="account-security-heading" class="text-base font-semibold text-slate-900">Account security</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Use a strong password with at least 12 characters.</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label for="password" class="grid gap-1.5 text-sm font-semibold text-slate-800">{{ $account->exists ? 'New password' : 'Password' }}
                        <div class="relative">
                            <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" @required(! $account->exists) aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" @if ($errors->has('password')) aria-describedby="password-error" @endif data-password-input class="min-h-11 w-full rounded-xl border border-slate-300 px-3 pe-14 font-normal data-[visibility-toggle]:[&::-ms-reveal]:hidden">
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
                    </label>
                    <label for="password_confirmation" class="grid gap-1.5 text-sm font-semibold text-slate-800">Confirm password
                        <div class="relative">
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" @required(! $account->exists) aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}" @if ($errors->has('password_confirmation')) aria-describedby="password-confirmation-error" @endif data-password-confirmation class="min-h-11 w-full rounded-xl border border-slate-300 px-3 pe-14 font-normal data-[visibility-toggle]:[&::-ms-reveal]:hidden">
                            <button type="button" data-password-toggle aria-controls="password_confirmation" aria-label="Show password" hidden class="group absolute inset-y-1 end-1 grid w-10 place-items-center rounded-lg text-lagoon-700 hover:bg-lagoon-50 focus-visible:outline-2 focus-visible:outline-lagoon-700">
                                <svg viewBox="0 0 24 24" class="size-5 group-data-[password-visible]:hidden" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg viewBox="0 0 24 24" class="hidden size-5 group-data-[password-visible]:block" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M10.7 5.1A11 11 0 0 1 12 5c6.5 0 10 7 10 7s-.5 1-1.4 2.2M6.6 6.6C3.6 8.6 2 12 2 12s3.5 7 10 7c2 0 3.8-.6 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2M3 3l18 18" />
                                </svg>
                            </button>
                        </div>
                        @error('password_confirmation')
                            <p id="password-confirmation-error" role="alert" class="text-sm font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                        <p data-password-mismatch-error role="alert" hidden class="text-sm font-medium text-rose-700">Passwords do not match.</p>
                    </label>
                </div>
                <p class="text-xs leading-5 text-slate-600">{{ $account->exists ? 'Leave both fields empty to keep the current password.' : 'Passwords must contain at least 12 characters.' }}</p>
            </section>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.users.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" data-admin-user-submit class="inline-flex min-h-11 items-center justify-center rounded-xl bg-lagoon-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-ocean-950 disabled:cursor-wait disabled:opacity-80">
                    <span data-admin-user-submit-label>{{ $account->exists ? 'Save changes' : 'Create account' }}</span>
                </button>
            </div>
        </form>
    </div>
@endsection
