<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveAdminUserRequest;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $query = $request->query('q');
        $search = is_string($query) ? Str::limit(trim($query), 150, '') : '';
        $role = $request->query('role');
        $status = $request->query('status');

        $query = User::query()
            ->when($search !== '', static function (Builder $query) use ($search): void {
                $query->where(static fn (Builder $query): Builder => $query
                    ->whereLike('name', '%'.$search.'%')
                    ->orWhereLike('email', '%'.$search.'%'));
            })
            ->when(in_array($role, [User::AdministratorRole, User::ResearcherRole], true),
                static fn (Builder $query): Builder => $query->where('role', $role))
            ->when(in_array($status, ['active', 'inactive'], true),
                static fn (Builder $query): Builder => $query->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->orderBy('id');
        $users = ($search === '' ? $query->paginate(15) : $query->simplePaginate(15))->withQueryString();

        $counts = User::query()->selectRaw(
            'count(*) as total, count(case when is_active = ? then 1 end) as active, count(case when role = ? then 1 end) as administrators',
            [true, User::AdministratorRole],
        )->first();

        return view('admin.users', [
            'users' => $users,
            'counts' => $counts,
            'search' => $search,
            'role' => $role,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.user-form', ['account' => new User]);
    }

    public function store(SaveAdminUserRequest $request): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request): void {
                $administrator = User::query()->lockForUpdate()->findOrFail($request->user()->id);
                abort_unless($administrator->isAdministrator(), 403);

                $attributes = $request->validated();
                $attributes['password'] = Hash::make($attributes['password']);

                $account = new User;
                $account->forceFill($attributes)->save();

                Activity::record(Activity::ResearcherCreated, $administrator, $account, [
                    'subject_label' => $account->name,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'An account already uses this email address.']);
        }

        return to_route('admin.users.index')->with('status', 'Account created.');
    }

    public function edit(User $user): View
    {
        return view('admin.user-form', ['account' => $user]);
    }

    public function update(SaveAdminUserRequest $request, User $user): RedirectResponse
    {
        $administratorId = $request->user()->id;
        $attributes = $request->validated();

        if (isset($attributes['password'])) {
            $attributes['password'] = Hash::make($attributes['password']);
        } else {
            unset($attributes['password']);
        }

        try {
            DB::transaction(function () use ($administratorId, $user, $attributes): void {
                $accounts = User::query()->whereKey([$administratorId, $user->id])
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                abort_unless($accounts->get($administratorId)?->isAdministrator(), 403);

                $account = $accounts->get($user->id);
                abort_unless($account instanceof User, 404);

                if ($account->id === $administratorId
                    && ($attributes['role'] !== User::AdministratorRole || ! $attributes['is_active'])) {
                    throw ValidationException::withMessages(['role' => 'You must keep your own administrator account active.']);
                }

                $wasActive = $account->is_active;
                $passwordChanged = isset($attributes['password']);
                $revokeSessions = $passwordChanged || ! $attributes['is_active'] || $account->role !== $attributes['role'];
                $account->forceFill($attributes);

                if ($account->isDirty('email')) {
                    $account->email_verified_at = null;
                    $revokeSessions = true;
                }

                if ($revokeSessions) {
                    $account->setRememberToken(Str::random(60));
                }

                $account->save();

                if ($wasActive !== (bool) $account->is_active) {
                    Activity::record(Activity::ResearcherStatusChanged, $accounts->get($administratorId), $account, [
                        'is_active' => (bool) $account->is_active,
                        'subject_label' => $account->name,
                    ]);
                }

                if ($revokeSessions && config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table'))
                        ->where('user_id', $account->id)->delete();
                }
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'An account already uses this email address.']);
        }

        return to_route('admin.users.index')->with('status', 'Account updated.');
    }
}
