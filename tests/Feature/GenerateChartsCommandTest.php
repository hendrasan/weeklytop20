<?php

use App\Models\User;
use App\Services\Spotify;
use Illuminate\Support\Facades\Artisan;

it('generates a chart for each user', function (): void {
    User::factory()->count(4)->create();

    $spotifyMock = Mockery::mock(Spotify::class);
    $spotifyMock
        ->shouldReceive('generateChart')
        ->times(4)
        ->with(Mockery::type(User::class));

    $this->app->instance(Spotify::class, $spotifyMock);

    Artisan::call('chart:generate');
});