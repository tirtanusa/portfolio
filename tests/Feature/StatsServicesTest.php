<?php

namespace Tests\Feature;

use App\Services\ChessStatsService;
use App\Services\GitHubStatsService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StatsServicesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_github_stats_service_parses_contribution_calendar_html(): void
    {
        $today = CarbonImmutable::today();
        $yesterday = $today->subDay();

        $html = <<<HTML
        <h2>15 contributions in the last year</h2>
        <table>
            <tbody>
                <tr>
                    <td id="contribution-day-component-0-0" data-date="{$yesterday->toDateString()}" data-level="2" class="ContributionCalendar-day"></td>
                    <td id="contribution-day-component-1-0" data-date="{$today->toDateString()}" data-level="4" class="ContributionCalendar-day"></td>
                </tr>
            </tbody>
        </table>
        <tool-tip for="contribution-day-component-0-0">3 contributions on yesterday.</tool-tip>
        <tool-tip for="contribution-day-component-1-0">12 contributions on today.</tool-tip>
        HTML;

        Http::fake([
            'https://github.com/users/tirtanusa/contributions' => Http::response($html, 200),
        ]);

        $stats = app(GitHubStatsService::class)->getContributionStats('tirtanusa');

        $this->assertTrue($stats['available']);
        $this->assertSame(15, $stats['totalContributions']);
        $this->assertSame(2, $stats['currentStreak']);
        $this->assertSame(2, $stats['longestStreak']);
        $this->assertSame(2, $stats['activeDays']);
        $this->assertNotEmpty($stats['weeks']);
    }

    public function test_github_stats_service_handles_offline_failure_gracefully(): void
    {
        Http::fake([
            'https://github.com/*' => Http::response('', 503),
        ]);

        $stats = app(GitHubStatsService::class)->getContributionStats('tirtanusa');

        $this->assertFalse($stats['available']);
        $this->assertSame(0, $stats['totalContributions']);
        $this->assertCount(53, $stats['weeks']);
    }

    public function test_chess_stats_service_parses_chesscom_profile_stats_and_archives(): void
    {
        $now = CarbonImmutable::now();
        $archiveMonth = $now->format('Y/m');
        $archiveUrl = "https://api.chess.com/pub/player/raspwooooootyn/games/{$archiveMonth}";

        Http::fake([
            'https://api.chess.com/pub/player/raspwooooootyn' => Http::response([
                'username' => 'raspwooooootyn',
                'name' => 'Mizu 水',
                'url' => 'https://www.chess.com/member/Raspwooooootyn',
                'country' => 'https://api.chess.com/pub/country/ID',
                'league' => 'Elite',
            ], 200),
            'https://api.chess.com/pub/player/raspwooooootyn/stats' => Http::response([
                'chess_rapid' => [
                    'last' => ['rating' => 1188],
                    'best' => ['rating' => 1204],
                    'record' => ['win' => 129, 'loss' => 110, 'draw' => 4],
                ],
                'chess_blitz' => [
                    'last' => ['rating' => 820],
                    'best' => ['rating' => 1337],
                    'record' => ['win' => 297, 'loss' => 329, 'draw' => 14],
                ],
                'tactics' => [
                    'highest' => ['rating' => 718],
                ],
            ], 200),
            'https://api.chess.com/pub/player/raspwooooootyn/games/archives' => Http::response([
                'archives' => [$archiveUrl],
            ], 200),
            $archiveUrl => Http::response([
                'games' => [
                    [
                        'end_time' => $now->subHour()->timestamp,
                        'time_class' => 'blitz',
                        'time_control' => '180+2',
                        'eco' => 'https://www.chess.com/openings/Sicilian-Defense-2.Nf3',
                        'pgn' => '1. e4 c5 2. Nf3 d6 1-0',
                        'white' => ['username' => 'Raspwooooootyn', 'rating' => 820, 'result' => 'win'],
                        'black' => ['username' => 'OpponentOne', 'rating' => 815, 'result' => 'resigned'],
                    ],
                    [
                        'end_time' => $now->subMinutes(10)->timestamp,
                        'time_class' => 'rapid',
                        'time_control' => '600',
                        'eco' => 'https://www.chess.com/openings/Italian-Game',
                        'pgn' => '1. e4 e5 2. Nf3 Nc6 3. Bc4 1/2-1/2',
                        'white' => ['username' => 'OpponentTwo', 'rating' => 1190, 'result' => 'agreed'],
                        'black' => ['username' => 'Raspwooooootyn', 'rating' => 1188, 'result' => 'agreed'],
                    ],
                ],
            ], 200),
        ]);

        $stats = app(ChessStatsService::class)->getChessStats('Raspwooooootyn');

        $this->assertTrue($stats['available']);
        $this->assertSame(1188, $stats['ratings']['rapid']['rating']);
        $this->assertSame(1204, $stats['ratings']['rapid']['peak']);
        $this->assertSame(820, $stats['ratings']['blitz']['rating']);
        $this->assertSame(718, $stats['tacticsPeak']);
        $this->assertSame(2, $stats['unbeatenStreak']);
        $this->assertSame(['W', 'D'], $stats['form']);
        $this->assertSame(2, $stats['heatmap']['totalGamesThisYear']);
        $this->assertCount(2, $stats['recentMatches']);
        $this->assertSame('vs OpponentTwo', $stats['recentMatches'][0]['opponent']);
    }

    public function test_homepage_renders_unified_activity_switcher_without_extra_chess_clutter(): void
    {
        Http::fake([
            'https://github.com/*' => Http::response('', 503),
            'https://api.chess.com/*' => Http::response([], 503),
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Activity');
        $response->assertSee('data-stats-tab="github"', false);
        $response->assertSee('data-stats-tab="chess"', false);
        $response->assertDontSee('Recent Matches');
        $response->assertDontSee('Overall Record');
        $response->assertDontSee('Puzzles Peak');
        $response->assertDontSee('Raspwooooootyn');
    }
}
