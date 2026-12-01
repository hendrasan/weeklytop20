<?php

namespace App\Services;

use App\Models\Chart;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use SpotifyWebAPI\Session;
use SpotifyWebAPI\SpotifyWebAPI;
use SpotifyWebAPI\SpotifyWebAPIAuthException;
use SpotifyWebAPI\SpotifyWebAPIException;
use Throwable;

class Spotify
{
    public function __construct(
        protected SpotifyWebAPI $spotify
    ) {}

    public function getChart(User $user): mixed
    {
        if (empty($user->spotify_access_token)) {
            return null;
        }

        try {
            $this->spotify->setAccessToken($user->spotify_access_token);

            $top20_tracks = $this->spotify->getMyTop('tracks', [
                'limit' => 20,
                'time_range' => 'short_term', // long_term | medium_term | short_term
            ]);

            return $top20_tracks;
        } catch (Throwable $e) {
            Log::error('[Services\Spotify] Error fetching chart from Spotify.', [
                'date' => now()->toDateTimeString(),
                'user_id' => $user->id,
                'user_name' => $user->name,
                'exception' => $e,
            ]);

            return null;
        }
    }

    public function generateChart(User $user, bool $hasRefreshedToken = false): ?bool
    {
        if (empty($user->spotify_access_token)) {
            Log::info('[Services\Spotify] Skipping chart generation because user has no Spotify access token.', [
                'date' => now()->toDateTimeString(),
                'user_id' => $user->id,
                'user_name' => $user->name,
            ]);

            return null;
        }

        try {
            $this->spotify->setAccessToken($user->spotify_access_token);

            $top20_tracks = $this->spotify->getMyTop('tracks', [
                'limit' => 20,
                'time_range' => 'short_term', // long_term | medium_term | short_term
            ]);

            $now = Carbon::now();
            $now_timestamp = $now->toDateTimeString();

            $latest_chart = Chart::where('user_id', $user->id)
                ->latest()
                ->first();

            if (! empty($latest_chart)) {
                $latest_chart_at = Carbon::createFromFormat('Y-m-d H:i:s', $latest_chart->created_at);

                // don't generate new chart if the latest chart is under 2 days old
                if (abs($now->diffInDays($latest_chart_at)) < 2) {
                    Log::info('[Services\Spotify] Skipping chart generation because latest chart is less than 2 days old.', [
                        'date' => $now_timestamp,
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                    ]);

                    return null;
                }

                // generate chart
                $new_chart = [];
                $current_chart = Chart::where('user_id', $user->id)
                    ->where('period', $latest_chart->period)
                    ->get();

                foreach ($top20_tracks->items as $key => $item) {
                    $track_current_chart = $current_chart->firstWhere('track_spotify_id', $item->id);
                    $track_current_position = $key + 1;
                    $track_peak_position = Chart::where('user_id', $user->id)
                        ->where('track_spotify_id', $item->id)
                        ->min('position');
                    if (empty($track_peak_position) || $track_current_position < $track_peak_position) {
                        $track_peak_position = $track_current_position;
                    }

                    $periods_on_chart = Chart::where('user_id', $user->id)
                        ->where('track_spotify_id', $item->id)
                        ->count();

                    // $is_reentry is true if the track is not on the latest chart but has been on the chart before
                    $is_reentry = empty($track_current_chart) && Chart::where('user_id', $user->id)->where('track_spotify_id', $item->id)->count() > 0 ? 1 : null;

                    $pushed_item = [
                        'user_id' => $user->id,
                        'period' => $latest_chart->period + 1,
                        'track_spotify_id' => $item->id,
                        'track_name' => $item->name,
                        'track_artist' => $item->artists[0]->name,
                        'track_data' => json_encode($item),
                        'position' => $track_current_position,
                        'last_position' => $track_current_chart->position ?? null,
                        'periods_on_chart' => $periods_on_chart + 1,
                        'peak_position' => $track_peak_position,
                        'is_reentry' => $is_reentry,
                        'created_at' => $now_timestamp,
                        'updated_at' => $now_timestamp,
                    ];

                    array_push($new_chart, $pushed_item);
                }

                Chart::insert($new_chart);
            } else {
                // otherwise, create a chart
                $new_chart = [];
                foreach ($top20_tracks->items as $key => $item) {
                    $pushed_item = [
                        'user_id' => $user->id,
                        'period' => 1,
                        'track_spotify_id' => $item->id,
                        'track_name' => $item->name,
                        'track_artist' => $item->artists[0]->name,
                        'track_data' => json_encode($item),
                        'position' => $key + 1,
                        'last_position' => null,
                        'periods_on_chart' => 1,
                        'peak_position' => $key + 1,
                        'is_reentry' => null,
                        'created_at' => $now_timestamp,
                        'updated_at' => $now_timestamp,
                    ];

                    array_push($new_chart, $pushed_item);
                }

                Chart::insert($new_chart);
            }

            return true;
        } catch (SpotifyWebAPIException $e) {
            if (! $hasRefreshedToken && $this->shouldRefreshToken($e)) {
                if (empty($user->spotify_refresh_token)) {
                    Log::warning('[Services\Spotify] Access token invalid/expired, but user has no refresh token.', [
                        'date' => now()->toDateTimeString(),
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                        'error' => $e->getMessage(),
                    ]);

                    return false;
                }

                Log::info('[Services\Spotify] Access token invalid/expired. Refreshing token...', [
                    'date' => now()->toDateTimeString(),
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'error' => $e->getMessage(),
                ]);

                try {
                    $session = new Session(
                        config('services.spotify.client_id'),
                        config('services.spotify.client_secret'),
                        config('services.spotify.redirect')
                    );

                    $refreshed = $session->refreshAccessToken($user->spotify_refresh_token);

                    if ($refreshed === false) {
                        Log::error('[Services\Spotify] Failed to refresh Spotify access token.', [
                            'date' => now()->toDateTimeString(),
                            'user_id' => $user->id,
                            'user_name' => $user->name,
                        ]);

                        return false;
                    }

                    $user->spotify_access_token = $session->getAccessToken();
                    $newRefreshToken = $session->getRefreshToken();
                    if (! empty($newRefreshToken)) {
                        $user->spotify_refresh_token = $newRefreshToken;
                    }
                    $user->save();

                    return $this->generateChart($user, true);
                } catch (SpotifyWebAPIAuthException $refreshException) {
                    if ($this->isRevokedRefreshToken($refreshException)) {
                        $user->disconnectSpotify();

                        Log::warning('[Services\Spotify] Spotify refresh token revoked or invalid. Disconnected user.', [
                            'date' => now()->toDateTimeString(),
                            'user_id' => $user->id,
                            'user_name' => $user->name,
                            'error' => $refreshException->getMessage(),
                        ]);

                        return false;
                    }

                    Log::error('[Services\Spotify] Auth exception while refreshing Spotify access token.', [
                        'date' => now()->toDateTimeString(),
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                        'exception' => $refreshException,
                    ]);

                    return false;
                } catch (Throwable $refreshException) {
                    Log::error('[Services\Spotify] Exception while refreshing Spotify access token.', [
                        'date' => now()->toDateTimeString(),
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                        'exception' => $refreshException,
                    ]);

                    return false;
                }
            }

            Log::error('[Services\Spotify] Spotify API error while generating chart.', [
                'date' => now()->toDateTimeString(),
                'user_id' => $user->id,
                'user_name' => $user->name,
                'error' => $e->getMessage(),
                'code' => $e->getCode(),
                'exception' => $e,
            ]);

            return false;
        } catch (Throwable $e) {
            Log::error('[Services\Spotify] Unexpected error while generating chart.', [
                'date' => now()->toDateTimeString(),
                'user_id' => $user->id,
                'user_name' => $user->name,
                'exception' => $e,
            ]);

            return false;
        }
    }

    protected function shouldRefreshToken(SpotifyWebAPIException $e): bool
    {
        return $e->hasExpiredToken()
            || $e->getCode() === 401
            || str_contains(strtolower($e->getMessage()), 'access token');
    }

    protected function isRevokedRefreshToken(SpotifyWebAPIAuthException $e): bool
    {
        if ($e->hasInvalidCredentials()) {
            return false;
        }

        if ($e->hasInvalidRefreshToken()) {
            return true;
        }

        $message = strtolower($e->getMessage());

        return str_contains($message, 'refresh token revoked')
            || str_contains($message, 'invalid refresh token')
            || str_contains($message, 'user disabled');
    }

    public function createPlaylist($user, $payload)
    {
        try {
            $playlist_name = $payload['title'] ?? 'Your Weekly Top 20';
            $tracks = $payload['tracks'] ?? [];

            if (empty($tracks)) {
                return false;
            }

            $new_playlist = $this->spotify->createPlaylist($user->spotify_id, [
                'name' => $playlist_name,
            ]);

            $this->spotify->addPlaylistTracks($new_playlist->id, $tracks);

            return $new_playlist;
        } catch (SpotifyWebAPIException $e) {
            Log::info($e);
            // if ($request->ajax()) {
            //     return response()->json([
            //         'status' => $e->getCode(),
            //         'message' => $e->getMessage()
            //     ]);
            // } else {
            //     return redirect('/');
            // }
        }
    }
}
