<?php

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

#[Signature('admin:create')]
#[Description('Membuat akun administrator PepePort secara aman melalui terminal.')]
class CreateAdminUser extends Command
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Perintah admin:create harus dijalankan secara interaktif di terminal.');

            return self::FAILURE;
        }

        $nameInput = $this->ask('Nama administrator');
        $emailInput = $this->ask('Alamat email administrator');
        $passwordInput = $this->secret('Kata sandi');
        $passwordConfirmationInput = $this->secret('Konfirmasi kata sandi');

        $name = is_string($nameInput) ? trim($nameInput) : '';
        $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
        $password = is_string($passwordInput) ? $passwordInput : '';
        $passwordConfirmation = is_string($passwordConfirmationInput) ? $passwordConfirmationInput : '';

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ],
            [
                'name' => $this->nameRules(),
                'email' => $this->emailRules(),
                'password' => $this->passwordRules(),
            ],
            [
                'name.required' => 'Nama administrator wajib diisi.',
                'name.max' => 'Nama administrator maksimal 255 karakter.',
                'email.required' => 'Alamat email wajib diisi.',
                'email.email' => 'Format alamat email tidak valid.',
                'email.max' => 'Alamat email maksimal 255 karakter.',
                'email.unique' => 'Alamat email tersebut sudah terdaftar.',
                'password.required' => 'Kata sandi wajib diisi.',
                'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
                'password.min' => 'Kata sandi minimal harus :min karakter.',
            ],
            [
                'name' => 'nama administrator',
                'email' => 'alamat email',
                'password' => 'kata sandi',
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $this->error('Alamat email tersebut sudah terdaftar.');

            return self::FAILURE;
        }

        $user = new User;
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ]);
        $user->save();

        $this->info("Akun administrator berhasil dibuat untuk email: {$user->email}");

        return self::SUCCESS;
    }
}
