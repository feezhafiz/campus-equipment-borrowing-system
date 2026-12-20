<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Create an administrator account (needed once on a new installation)';

    public function handle(): int
    {
        $data = [
            'matric_staff_no' => trim((string) $this->ask('Staff No.')),
            'name' => trim((string) $this->ask('Full name')),
            'password' => $this->secret('Password (at least 8 characters, with letters and numbers)'),
            'password_confirmation' => $this->secret('Confirm password'),
        ];
        $validator = Validator::make($data, [
            'matric_staff_no' => ['required', 'string', 'max:50', 'unique:users,matric_staff_no'],
            'name' => ['required', 'string', 'max:120'],
            'password' => ['required', 'confirmed', Password::defaults(), 'max:72'],
        ], attributes: ['matric_staff_no' => 'staff no.']);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        User::create(['matric_staff_no' => $data['matric_staff_no'], 'name' => $data['name'], 'password_hash' => Hash::make($data['password']), 'role' => 'Administrator']);
        $this->info("Administrator {$data['matric_staff_no']} created. You can sign in now.");

        return self::SUCCESS;
    }
}
