<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Create an administrator using hidden password input';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run admin:create interactively. Password arguments are not accepted.');

            return self::FAILURE;
        }
        $data = [
            'name' => $this->ask('Name'),
            'username' => strtolower(trim((string) $this->ask('Username'))),
            'password' => $this->secret('Password'),
            'password_confirmation' => $this->secret('Confirm Password'),
        ];
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9._-]+$/', 'unique:admins,username'],
            'password' => ['required', 'string', 'max:1024', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        Admin::create(collect($validator->validated())->except('password_confirmation')->all());
        $this->info('Admin created successfully.');

        return self::SUCCESS;
    }
}
