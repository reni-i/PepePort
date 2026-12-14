<?php

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

#[Signature('app:deploy-production-content')]
#[Description('Run production migrations, seed village content, and bootstrap admin')]
class DeployProductionContent extends Command
{
    use PasswordValidationRules, ProfileValidationRules;

    public function handle(): int
    {
        $this->info('Running production migrations...');

        $exitCode = Artisan::call('migrate', [
            '--force' => true,
        ]);

        $this->output->write(Artisan::output());

        if ($exitCode !== self::SUCCESS) {
            return self::FAILURE;
        }

        $seeders = [
            \Database\Seeders\VillageProfileSeeder::class,
            \Database\Seeders\NewsSeeder::class,
            \Database\Seeders\VillageActivitySeeder::class,
            \Database\Seeders\VillageServiceSeeder::class,
            \Database\Seeders\VillageKnowledgeSeeder::class,
        ];

        foreach ($seeders as $seeder) {
            $this->newLine();
            $this->info("Running {$seeder}...");

            $exitCode = Artisan::call('db:seed', [
                '--class' => $seeder,
                '--force' => true,
            ]);

            $this->output->write(Artisan::output());

            if ($exitCode !== self::SUCCESS) {
                $this->error("Seeder failed: {$seeder}");

                return self::FAILURE;
            }
        }

        $this->newLine();
        $this->info('Checking production administrator...');

        $name = trim((string) getenv('PEPEPORT_ADMIN_NAME'));
        $email = strtolower(trim((string) getenv('PEPEPORT_ADMIN_EMAIL')));
        $password = (string) getenv('PEPEPORT_ADMIN_PASSWORD');

        // If all bootstrap variables are absent, skip admin creation.
        if ($name === '' && $email === '' && $password === '') {
            $this->warn('Admin bootstrap skipped: no admin environment variables provided.');
        } else {
            $validator = Validator::make(
                [
                    'name' => $name,
                    'email' => $email,
                    'password' => $password,
                    'password_confirmation' => $password,
                ],
                [
                    'name' => $this->nameRules(),
                    'email' => ['required', 'string', 'email', 'max:255'],
                    'password' => $this->passwordRules(),
                ]
            );

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $this->error($message);
                }

                return self::FAILURE;
            }

            $existingAdmin = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->first();

            if ($existingAdmin) {
                $this->warn('Administrator email already exists. Existing account was not modified.');
            } else {
                $admin = new User();

                $admin->forceFill([
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'role' => UserRole::Admin,
                    'email_verified_at' => now(),
                ]);

                $admin->save();

                $this->info('Production administrator created successfully.');
            }
        }

        $this->newLine();
        $this->info('Production deployment completed.');

        return self::SUCCESS;
    }
}
