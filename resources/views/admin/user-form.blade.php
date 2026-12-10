@extends('layouts.app')

@section('title', $account->exists ? 'Edit user' : 'Add user')
@section('page-heading', 'Administration')

@section('content')
    @php($editingOwnAccount = $account->exists && $account->is(auth()->user()))

    <div class="flex max-w-2xl flex-col gap-5">
        <a href="{{ route('admin.users.index') }}" class="w-fit text-sm font-semibold text-lagoon-700 hover:underline">Back to users</a>

        <form method="POST" action="{{ $account->exists ? route('admin.users.update', $account) : route('admin.users.store') }}" aria-labelledby="user-form-heading" class="grid gap-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            @csrf
            @if ($account->exists)
                @method('PATCH')
            @endif

            <h2 id="user-form-heading" class="flex items-center gap-3 text-xl font-semibold tracking-tight text-slate-950">
                @include('admin.card-icon', ['icon' => 'users'])
                {{ $account->exists ? 'Edit user' : 'Add user' }}
            </h2>

            @if ($errors->any())
                <ul role="alert" class="list-inside list-disc rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <label class="grid gap-1.5 text-sm font-semibold text-slate-800">Full name
                <input name="name" value="{{ old('name', $account->name) }}" autocomplete="off" required maxlength="255" class="min-h-11 rounded-xl border border-slate-300 px-3 font-normal">
            </label>
            <label class="grid gap-1.5 text-sm font-semibold text-slate-800">Email
                <input name="email" type="email" value="{{ old('email', $account->email) }}" autocomplete="off" required maxlength="255" class="min-h-11 rounded-xl border border-slate-300 px-3 font-normal">
            </label>

            @if ($editingOwnAccount)
                <input type="hidden" name="role" value="admin">
                <input type="hidden" name="is_active" value="1">
                <p class="text-sm text-slate-600">Your account is an active administrator. Another administrator can change your role or account status.</p>
                @else
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="grid gap-1.5 text-sm font-semibold text-slate-800">Role
                            <select name="role" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 font-normal">
                                <option value="researcher" @selected(old('role', $account->role) === 'researcher')>Researcher</option>
                                <option value="admin" @selected(old('role', $account->role) === 'admin')>Admin</option>
                            </select>
                        </label>
                        @if ($account->exists)
                            <label class="grid gap-1.5 text-sm font-semibold text-slate-800">Account status
                                <select name="is_active" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 font-normal">
                                    <option value="1" @selected(old('is_active', $account->is_active) == '1')>Active</option>
                                    <option value="0" @selected(old('is_active', $account->is_active) == '0')>Inactive</option>
                                </select>
                            </label>
                        @else
                            <p class="self-end text-sm leading-6 text-slate-600">New accounts start inactive. Activate this account after it has been created.</p>
                        @endif
                    </div>
                @endif

            <div class="grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2">
                <label class="grid gap-1.5 text-sm font-semibold text-slate-800">{{ $account->exists ? 'New password' : 'Password' }}
                    <input name="password" type="password" autocomplete="new-password" minlength="12" @required(! $account->exists) class="min-h-11 rounded-xl border border-slate-300 px-3 font-normal">
                </label>
                <label class="grid gap-1.5 text-sm font-semibold text-slate-800">Confirm password
                    <input name="password_confirmation" type="password" autocomplete="new-password" @required(! $account->exists) class="min-h-11 rounded-xl border border-slate-300 px-3 font-normal">
                </label>
                <p class="text-xs leading-5 text-slate-600 sm:col-span-2">{{ $account->exists ? 'Leave both fields empty to keep the current password. A new password must contain at least 12 characters.' : 'Use at least 12 characters.' }}</p>
            </div>

            <button class="w-fit rounded-xl bg-lagoon-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-ocean-950">{{ $account->exists ? 'Save changes' : 'Create account' }}</button>
        </form>
    </div>
@endsection
