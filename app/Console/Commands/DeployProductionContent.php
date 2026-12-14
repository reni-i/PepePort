<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

#[Signature('app:deploy-production-content')]
#[Description('Run production migrations and seed verified village content')]
class DeployProductionContent extends Command
{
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
        $this->info('Production content deployment completed.');

        return self::SUCCESS;
    }
}
