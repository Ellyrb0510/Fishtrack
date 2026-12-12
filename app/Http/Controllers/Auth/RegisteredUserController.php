<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        $this->ensureFirstAccountSetupIsAvailable();

        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureFirstAccountSetupIsAvailable();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = Cache::lock('fishtrack:first-account-setup', 30)->get(function () use ($validated): User {
            $this->ensureFirstAccountSetupIsAvailable();

            return User::create([
                'name' => $validated['name'],
                'email' => Str::lower($validated['email']),
                'password' => Hash::make($validated['password']),
            ]);
        });

        if (! $user instanceof User) {
            return back()
                ->withErrors(['email' => 'Account setup is already in progress. Try signing in shortly.'])
                ->onlyInput('name', 'email');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    private function ensureFirstAccountSetupIsAvailable(): void
    {
        abort_unless(
            (app()->environment(['local', 'testing']) || config('services.fishtrack.initial_registration'))
                && ! User::query()->exists(),
            404,
        );
    }
}
