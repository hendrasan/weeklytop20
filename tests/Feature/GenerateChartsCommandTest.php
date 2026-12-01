<?php

use App\Models\User;
use App\Services\Spotify;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

it('generates a chart for each user', function (): void {
    User::factory()->count(4)->create();

    $spotifyMock = Mockery::mock(Spotify::class);
    $spotifyMock
        ->shouldReceive('generateChart')
        ->times(4)
        ->with(Mockery::type(User::class))
        ->andReturn(true);

    $this->app->instance(Spotify::class, $spotifyMock);

    Artisan::call('chart:generate');
});

it('logs date, user name, and status for each processed user', function (): void {
    Carbon::setTestNow('2026-11-30 12:00:00');

    $generatedUser = User::factory()->create(['name' => 'Alice']);
    $skippedUser = User::factory()->create(['name' => 'Bob']);
    $failedUser = User::factory()->create(['name' => 'Charlie']);

    $spotifyMock = Mockery::mock(Spotify::class);
    $spotifyMock
        ->shouldReceive('generateChart')
        ->once()
        ->with(Mockery::on(fn (User $user): bool => $user->is($generatedUser)))
        ->andReturn(true);
    $spotifyMock
        ->shouldReceive('generateChart')
        ->once()
        ->with(Mockery::on(fn (User $user): bool => $user->is($skippedUser)))
        ->andReturn(null);
    $spotifyMock
        ->shouldReceive('generateChart')
        ->once()
        ->with(Mockery::on(fn (User $user): bool => $user->is($failedUser)))
        ->andReturn(false);

    $this->app->instance(Spotify::class, $spotifyMock);

    Log::spy();

    $this->artisan('chart:generate')
        ->expectsOutputToContain('[2026-11-30 12:00:00] Starting chart generation for 3 users...')
        ->expectsOutputToContain("[2026-11-30 12:00:00] User #{$generatedUser->id} (Alice): generated")
        ->expectsOutputToContain("[2026-11-30 12:00:00] User #{$skippedUser->id} (Bob): skipped")
        ->expectsOutputToContain("[2026-11-30 12:00:00] User #{$failedUser->id} (Charlie): failed")
        ->expectsOutputToContain('[2026-11-30 12:00:00] Chart generation finished! Generated: 1, Skipped: 1, Failed: 1.')
        ->assertSuccessful();

    Log::shouldHaveReceived('info')
        ->with('[Commands\GenerateCharts] Processed user chart generation.', [
            'date' => '2026-11-30 12:00:00',
            'user_id' => $generatedUser->id,
            'user_name' => 'Alice',
            'status' => 'generated',
        ])
        ->once();

    Log::shouldHaveReceived('info')
        ->with('[Commands\GenerateCharts] Processed user chart generation.', [
            'date' => '2026-11-30 12:00:00',
            'user_id' => $skippedUser->id,
            'user_name' => 'Bob',
            'status' => 'skipped',
        ])
        ->once();

    Log::shouldHaveReceived('info')
        ->with('[Commands\GenerateCharts] Processed user chart generation.', [
            'date' => '2026-11-30 12:00:00',
            'user_id' => $failedUser->id,
            'user_name' => 'Charlie',
            'status' => 'failed',
        ])
        ->once();

    Carbon::setTestNow();
});

it('skips users who have disconnected their Spotify account', function (): void {
    $connectedUser = User::factory()->create(['name' => 'Connected User']);
    User::factory()->spotifyDisconnected()->create(['name' => 'Disconnected User']);
    User::factory()->create([
        'name' => 'Empty Token User',
        'spotify_access_token' => '',
        'spotify_refresh_token' => '',
    ]);

    $spotifyMock = Mockery::mock(Spotify::class);
    $spotifyMock
        ->shouldReceive('generateChart')
        ->once()
        ->with(Mockery::on(fn (User $user): bool => $user->is($connectedUser)))
        ->andReturn(true);

    $this->app->instance(Spotify::class, $spotifyMock);

    $this->artisan('chart:generate')
        ->expectsOutputToContain('Starting chart generation for 1 users...')
        ->expectsOutputToContain('Chart generation finished! Generated: 1, Skipped: 0, Failed: 0.')
        ->assertSuccessful();
});
