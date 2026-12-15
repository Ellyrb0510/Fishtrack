@extends('layouts.app')

@section('title', 'Manage users')
@section('page-heading', 'Administration')

@section('content')
    <div class="flex flex-col gap-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-col gap-2">
                <h2 class="text-2xl font-semibold tracking-tight text-slate-950">Manage users</h2>
                <p class="text-sm leading-6 text-slate-600">Create accounts, assign roles, and manage access to FishTrack.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('admin.monitoring.index') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Monitoring records</a>
                <a href="{{ route('admin.users.create') }}" class="rounded-xl bg-lagoon-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-ocean-950">Add user</a>
            </div>
        </header>

        @if (session('status'))
            <p role="status" class="rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-900">{{ session('status') }}</p>
        @endif

        <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="User account summary">
            @foreach ([
                ['Total users', $counts->total, 'users'],
                ['Active', $counts->active, 'active'],
                ['Inactive', $counts->total - $counts->active, 'inactive'],
                ['Admins', $counts->administrators, 'shield'],
            ] as [$label, $count, $icon])
                @include('admin.metric-card', ['value' => number_format($count)])
            @endforeach
        </dl>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white" aria-labelledby="user-accounts-heading">
            <h2 id="user-accounts-heading" class="flex items-center gap-3 border-b border-slate-100 p-4 text-base font-semibold text-slate-900 sm:px-5">
                @include('admin.card-icon', ['icon' => 'users'])
                User accounts
            </h2>
            <form method="GET" action="{{ route('admin.users.index') }}" class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-2 xl:grid-cols-[minmax(12rem,2fr)_1fr_1fr_auto] xl:items-end sm:p-5">
                <label class="grid gap-1 text-sm font-medium text-slate-700">Search users
                    <input type="search" name="q" value="{{ $search }}" maxlength="150" placeholder="Name or email" class="min-h-11 rounded-xl border border-slate-300 px-3">
                </label>
                <label class="grid gap-1 text-sm font-medium text-slate-700">Role
                    <select name="role" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3">
                        <option value="">All roles</option>
                        <option value="admin" @selected($role === 'admin')>Admin</option>
                        <option value="researcher" @selected($role === 'researcher')>Researcher</option>
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-medium text-slate-700">Status
                    <select name="status" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3">
                        <option value="">All statuses</option>
                        <option value="active" @selected($status === 'active')>Active</option>
                        <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                    </select>
                </label>
                <button class="min-h-11 rounded-xl bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-ocean-950">Apply filters</button>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full table-fixed text-left text-sm md:table-auto">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th scope="col" class="px-3 py-3 font-semibold sm:px-5">Name</th>
                            <th scope="col" class="hidden px-5 py-3 font-semibold md:table-cell">Email</th>
                            <th scope="col" class="hidden px-5 py-3 font-semibold md:table-cell">Role</th>
                            <th scope="col" class="hidden px-5 py-3 font-semibold md:table-cell">Status</th>
                            <th scope="col" class="w-24 px-3 py-3 text-right font-semibold sm:w-32 sm:px-5 md:w-auto">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($users as $account)
                            @php($roleLabel = $account->role === \App\Models\User::AdministratorRole ? 'Admin' : 'Researcher')
                            @php($statusLabel = $account->is_active ? 'Active' : 'Inactive')
                            <tr>
                                <th scope="row" class="px-3 py-4 font-semibold wrap-anywhere text-slate-900 sm:px-5">
                                    {{ $account->name }}
                                    <span class="mt-1 block text-xs font-normal text-slate-600 md:hidden">{{ $account->email }}</span>
                                    <span class="mt-1 block text-xs font-normal text-slate-600 md:hidden">{{ $roleLabel }} · {{ $statusLabel }}</span>
                                </th>
                                <td class="hidden px-5 py-4 wrap-anywhere text-slate-600 md:table-cell">{{ $account->email }}</td>
                                <td class="hidden px-5 py-4 text-slate-700 md:table-cell">{{ $roleLabel }}</td>
                                <td class="hidden px-5 py-4 md:table-cell">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $account->is_active ? 'bg-teal-50 text-teal-900' : 'bg-slate-100 text-slate-700' }}">{{ $statusLabel }}</span>
                                </td>
                                <td class="px-3 py-4 text-right align-top sm:px-5 md:align-middle">
                                    <a href="{{ route('admin.users.edit', $account) }}" aria-label="Edit {{ $account->name }}" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg px-2 font-semibold text-lagoon-700 hover:underline focus-visible:outline-2 focus-visible:outline-lagoon-700 md:min-h-0 md:min-w-0 md:px-0">Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="px-5 py-10 text-center text-slate-500 md:hidden">No accounts match these filters.</td>
                                <td colspan="5" class="hidden px-5 py-10 text-center text-slate-500 md:table-cell">No accounts match these filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($users->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $users->links() }}</div>
            @endif
        </section>
    </div>
@endsection
