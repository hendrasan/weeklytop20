<?php

namespace Tests\Unit;

use App\Models\Chart;
use App\Models\User;
use App\Services\ChartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ChartServiceTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_returns_user_chart_with_aggregates()
    {
        $user = User::factory()->create();
        // Create chart data for the user
        Chart::factory()->count(3)->create([
            'user_id' => $user->id,
            'created_at' => now(),
            'track_spotify_id' => 'track1',
            'position' => 1,
            'periods_on_chart' => 1,
        ]);

        $service = new ChartService;
        $result = $service->getUserChartWithAggregates($user, now()->year);

        $this->assertNotEmpty($result);
        $this->assertEquals('track1', $result->first()->track_spotify_id);
        $this->assertArrayHasKey('score', $result->first()->getAttributes());
    }

    #[Test]
    public function it_returns_structured_chart_runs_scoped_to_the_requested_year()
    {
        $user = User::factory()->create();

        // Track appears in 2024 and 2025 — only 2025 should be included for 2025 rewind
        Chart::factory()->create([
            'user_id' => $user->id,
            'period' => 1,
            'track_spotify_id' => 'track1',
            'position' => 10,
            'created_at' => '2024-12-23 12:00:00',
        ]);

        Chart::factory()->create([
            'user_id' => $user->id,
            'period' => 2,
            'track_spotify_id' => 'track1',
            'position' => 4,
            'created_at' => '2025-01-06 12:00:00',
        ]);

        Chart::factory()->create([
            'user_id' => $user->id,
            'period' => 5,
            'track_spotify_id' => 'track1',
            'position' => 1,
            'created_at' => '2025-01-27 12:00:00',
        ]);

        $service = new ChartService;
        $result = $service->getUserChartWithAggregates($user, 2025);

        $track = $result->first();
        $runs = json_decode($track->chart_runs, true);
        usort($runs, fn ($a, $b) => $a['period'] <=> $b['period']);

        $this->assertCount(2, $runs);
        $this->assertEquals([
            ['period' => 2, 'chart_date' => '2025-01-06', 'position' => 4],
            ['period' => 5, 'chart_date' => '2025-01-27', 'position' => 1],
        ], $runs);
    }
}
