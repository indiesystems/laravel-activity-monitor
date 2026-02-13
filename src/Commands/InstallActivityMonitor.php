<?php

namespace IndieSystems\ActivityMonitor\Commands;

use Illuminate\Console\Command;

class InstallActivityMonitor extends Command
{
    protected $signature = 'activity-monitor:install
                            {--tenant : Enable multi-tenant support (stancl/tenancy)}
                            {--no-migration : Skip running migrations}
                            {--no-config : Skip publishing config}';

    protected $description = 'Install and configure the Activity Monitor package';

    public function handle(): int
    {
        $this->info('Installing Activity Monitor...');
        $this->newLine();

        // Step 1: Check Spatie dependency
        $this->checkDependencies();

        // Step 2: Publish config
        if (!$this->option('no-config')) {
            $this->publishConfig();
        }

        // Step 3: Publish and run migrations
        if (!$this->option('no-migration')) {
            $this->runMigrations();
        }

        // Step 4: Detect and configure optional features
        $this->configureOptionalFeatures();

        // Step 5: Show post-install instructions
        $this->showPostInstallInstructions();

        $this->newLine();
        $this->info('Activity Monitor installed successfully!');

        return Command::SUCCESS;
    }

    protected function checkDependencies(): void
    {
        $this->components->task('Checking spatie/laravel-activitylog', function () {
            if (!class_exists(\Spatie\Activitylog\Models\Activity::class)) {
                $this->newLine();
                $this->error('spatie/laravel-activitylog is required but not installed.');
                $this->line('  Run: composer require spatie/laravel-activitylog');
                return false;
            }
            return true;
        });

        // Check if Spatie's base migration has run
        $this->components->task('Checking activity_log table exists', function () {
            try {
                $connection = config('activitylog.database_connection');
                $table = config('activitylog.table_name', 'activity_log');
                return \Illuminate\Support\Facades\Schema::connection($connection)->hasTable($table);
            } catch (\Exception $e) {
                return false;
            }
        });
    }

    protected function publishConfig(): void
    {
        $this->components->task('Publishing config', function () {
            $this->callSilently('vendor:publish', [
                '--tag' => 'activity-monitor-config',
            ]);
            return true;
        });

        // Also ensure Spatie's config is published
        if (!file_exists(config_path('activitylog.php'))) {
            $this->components->task('Publishing spatie/activitylog config', function () {
                $this->callSilently('vendor:publish', [
                    '--provider' => 'Spatie\Activitylog\ActivitylogServiceProvider',
                    '--tag' => 'activitylog-config',
                ]);
                return true;
            });
        }
    }

    protected function runMigrations(): void
    {
        $this->components->task('Running migrations', function () {
            $this->callSilently('migrate');
            return true;
        });
    }

    protected function configureOptionalFeatures(): void
    {
        // Detect Sanctum
        $hasSanctum = class_exists(\Laravel\Sanctum\PersonalAccessToken::class);
        $this->components->task(
            'Detecting laravel/sanctum',
            fn () => $hasSanctum
        );

        if ($hasSanctum) {
            $this->line('    Token observer and LogsTokenActivity trait are available.');
        } else {
            $this->line('    Token logging disabled (install laravel/sanctum to enable).');
        }

        // Detect stancl/tenancy
        $hasTenancy = class_exists(\Stancl\Tenancy\Tenancy::class);
        $this->components->task(
            'Detecting stancl/tenancy',
            fn () => $hasTenancy
        );

        if ($this->option('tenant') || $hasTenancy) {
            if ($hasTenancy) {
                $this->line('    Multi-tenant support available. Enable in config/activity-monitor.php:');
                $this->line("    'tenant' => ['enabled' => true]");
            } else {
                $this->warn('    --tenant flag used but stancl/tenancy not installed.');
                $this->line('    Run: composer require stancl/tenancy');
            }
        }
    }

    protected function showPostInstallInstructions(): void
    {
        $this->newLine();
        $this->components->info('Post-install steps:');
        $this->newLine();

        $this->line('  1. Register the middleware in your HTTP Kernel:');
        $this->newLine();
        $this->line("     // app/Http/Kernel.php → \$middlewareGroups['web']");
        $this->line("     \IndieSystems\ActivityMonitor\Http\Middleware\ActivityMonitor::class,");
        $this->newLine();

        $this->line('  2. Add the trait to models you want to monitor:');
        $this->newLine();
        $this->line('     use IndieSystems\ActivityMonitor\Traits\MonitorsActivity;');
        $this->line('     class User extends Model { use MonitorsActivity; }');
        $this->newLine();

        $this->line('  3. Visit /activity-monitor to see the dashboard.');
        $this->newLine();

        $this->line('  4. (Optional) Publish views to customize:');
        $this->line('     php artisan vendor:publish --tag=activity-monitor-views');
        $this->newLine();

        $this->line('  5. (Optional) Schedule daily cleanup in your Kernel:');
        $this->line("     \$schedule->command('activitylog:clean')->daily();");
    }
}
