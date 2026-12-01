<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Spotify;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class GenerateCharts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'chart:generate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate charts for all users who want to have updated charts';

    /**
     * Create a new command instance.
     */
    public function __construct(
        protected Spotify $spotify
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $startedAt = now()->toDateTimeString();
        $total = User::spotifyConnected()->count();

        $this->info("[{$startedAt}] Starting chart generation for {$total} users...");
        Log::info('[Commands\GenerateCharts] Starting chart generation.', [
            'date' => $startedAt,
            'total_users' => $total,
        ]);

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $generated = 0;
        $skipped = 0;
        $failed = 0;

        User::spotifyConnected()->cursor()->each(function (User $user) use ($bar, &$generated, &$skipped, &$failed): void {
            $result = $this->spotify->generateChart($user);

            if ($result === true) {
                $status = 'generated';
                $generated++;
            } elseif ($result === false) {
                $status = 'failed';
                $failed++;
            } else {
                $status = 'skipped';
                $skipped++;
            }

            $processedAt = now()->toDateTimeString();

            Log::info('[Commands\GenerateCharts] Processed user chart generation.', [
                'date' => $processedAt,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'status' => $status,
            ]);

            $this->newLine();
            $this->line("[{$processedAt}] User #{$user->id} ({$user->name}): {$status}");

            $bar->advance();
        });

        $bar->finish();

        $finishedAt = now()->toDateTimeString();

        $this->info(PHP_EOL."[{$finishedAt}] Chart generation finished! Generated: {$generated}, Skipped: {$skipped}, Failed: {$failed}.");
        Log::info('[Commands\GenerateCharts] Chart generation finished.', [
            'date' => $finishedAt,
            'total_users' => $total,
            'generated' => $generated,
            'skipped' => $skipped,
            'failed' => $failed,
        ]);
    }
}
