<?php

use App\Models\FishSpecies;
use App\Models\User;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

DevCommands::artisan('queue:work database --queue=video-processing,default --sleep=1 --tries=1 --timeout=86340 --no-interaction', 'queue');

Event::listen(CommandStarting::class, static function (CommandStarting $event): void {
    if ($event->command !== 'serve') {
        return;
    }

    $scanDirectory = getenv('PHP_INI_SCAN_DIR');
    $_ENV['PHP_INI_SCAN_DIR'] = $scanDirectory === false ? PATH_SEPARATOR.config_path() : $scanDirectory;
    ServeCommand::$passthroughVariables[] = 'PHP_INI_SCAN_DIR';
});

Artisan::command('fishtrack:grant-admin {email}', function (string $email): int {
    $granted = DB::transaction(function () use ($email): bool {
        $user = User::query()->where('email', Str::lower(trim($email)))
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();

        if ($user === null) {
            return false;
        }

        $user->forceFill(['role' => User::AdministratorRole])->save();

        return true;
    });

    if (! $granted) {
        $this->error('No active account was found for that email address.');

        return 1;
    }

    $this->info('Administrator access granted. Open Administration after signing in.');

    return 0;
})->purpose('Grant administrator access to an existing active FishTrack account');

Artisan::command('fishtrack:create-user {email}', function (string $email): int {
    if (! $this->input->isInteractive()) {
        $this->error('Run this command in a terminal to enter the password securely.');

        return 1;
    }

    $validator = Validator::make([
        'name' => $this->ask('Full name'),
        'email' => Str::lower(trim($email)),
        'password' => $this->secret('Password'),
        'password_confirmation' => $this->secret('Confirm password'),
    ], [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'confirmed', Password::defaults()],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $attributes = $validator->validated();
    $attributes['password'] = Hash::make($attributes['password']);
    User::query()->create($attributes);
    $this->info('FishTrack account created.');

    return 0;
})->purpose('Create a FishTrack account from the server terminal');

Artisan::command(
    'fishtrack:species {slug} {--scientific-name=} {--description=}',
    function (string $slug): int {
        $species = FishSpecies::query()->where('slug', $slug)->first();

        if ($species === null) {
            $this->error('Unknown species slug. The species must be in the FishTrack catalog.');

            return 1;
        }

        $metadata = array_filter([
            'scientific_name' => $this->option('scientific-name'),
            'description' => $this->option('description'),
        ], static fn (mixed $value): bool => $value !== null);

        $validator = Validator::make($metadata, [
            'scientific_name' => ['string', 'max:150'],
            'description' => ['string', 'max:2000'],
        ]);

        if ($validator->fails() || $metadata === []) {
            $this->error($validator->errors()->first() ?: 'Provide a scientific name or description to update.');

            return 1;
        }

        $species->update($validator->validated());
        $this->info('Species information saved.');

        return 0;
    },
)->purpose('Update species information shown in Settings');
