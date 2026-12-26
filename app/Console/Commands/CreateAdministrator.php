<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateAdministrator extends Command
{
    protected $signature = 'salashare:admin {email} {--name=}';

    protected $description = 'Create the initial SalaShare administrator';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Name');
        $password = $this->secret('Password');
        $confirmation = $this->secret('Confirm password');

        $validator = Validator::make([
            'email' => Str::lower($this->argument('email')),
            'name' => $name,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create($validator->safe()->only(['email', 'name', 'password']) + ['role' => 'admin', 'is_active' => true]);
        $this->info('Administrator created.');

        return self::SUCCESS;
    }
}
