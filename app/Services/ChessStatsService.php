<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ChessStatsService
{
    /**
     * Supported time-control modes matching personal-chess-app.
     *
     * @var array<int, string>
     */
    private const MODES = ['rapid', 'blitz', 'bullet', 'classic'];

    /**
     * Chess.com stats JSON keys for each normalized mode.
     *
     * @var array<string, string>
     */
    private const STAT_KEYS = [
        'rapid' => 'chess_rapid',
        'blitz' => 'chess_blitz',
        'bullet' => 'chess_bullet',
        'classic' => 'chess_daily',
    ];

    /**
     * Display labels for each chess mode.
     *
     * @var array<string, string>
     */
    private const MODE_LABELS = [
        'rapid' => 'Rapid',
        'blitz' => 'Blitz',
        'bullet' => 'Bullet',
        'classic' => 'Classical',
    ];

    /**
     * Fetch and format Chess.com profile, ratings, W/D/L summary, form, recent matches, and 1-year heatmap.
     *
     * @return array<string, mixed>
     */
    public function getChessStats(?string $username = null): array
    {
        $username = trim((string) ($username ?? config('services.chess.username', 'Raspwooooootyn')));
        if ($username === '') {
            return $this->emptyStats('');
        }

        $normalized = strtolower($username);
        $cacheKey = 'chess_portfolio_stats_'.$normalized;
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ($cached['available'] ?? false) === true) {
            return $cached;
        }

        $stats = $this->fetchLiveChessComStats($normalized);

        if ($stats['available']) {
            $ttl = max(60, (int) config('services.chess.cache_ttl', 1800));
            Cache::put($cacheKey, $stats, now()->addSeconds($ttl));
        }

        return $stats;
    }

    /**
     * Fetch player profile, mode stats, and 1-year archives from Chess.com PubAPI.
     *
     * @return array<string, mixed>
     */
    private function fetchLiveChessComStats(string $normalizedUsername): array
    {
        $profile = $this->fetchProfile($normalizedUsername);
        if ($profile === null) {
            return $this->emptyStats($normalizedUsername);
        }

        $rawStats = $this->fetchStatsPayload($normalizedUsername);
        $ratings = $this->extractModeStats($rawStats);
        $tacticsPeak = $this->extractTacticsPeak($rawStats);

        [
            'recent_games' => $recentGames,
            'daily_activities' => $dailyActivities,
        ] = $this->fetchChessComGamesAndActivity($normalizedUsername, 5);

        $summary = $this->buildSummary($ratings, $dailyActivities);
        $heatmap = $this->buildActivityHeatmap($dailyActivities);

        return [
            'available' => true,
            'platform' => 'Chess.com',
            'profile' => $profile,
            'ratings' => $ratings,
            'tacticsPeak' => $tacticsPeak,
            'summary' => $summary,
            'form' => $this->buildForm($recentGames),
            'unbeatenStreak' => $this->calculateUnbeatenStreak($recentGames),
            'recentMatches' => $this->formatRecentMatches($recentGames),
            'heatmap' => $heatmap,
        ];
    }

    /**
     * Fetch Chess.com public player profile.
     *
     * @return array<string, mixed>|null
     */
    private function fetchProfile(string $normalizedUsername): ?array
    {
        $response = $this->requestChessCom(
            'https://api.chess.com/pub/player/'.rawurlencode($normalizedUsername),
        );

        if ($response === null || ! $response->successful()) {
            return null;
        }

        /** @var array<string, mixed> $payload */
        $payload = $response->json() ?? [];
        $username = (string) ($payload['username'] ?? $normalizedUsername);
        $countryUrl = isset($payload['country']) ? (string) $payload['country'] : '';
        $countryCode = $countryUrl !== '' ? strtoupper(basename($countryUrl)) : null;

        return [
            'username' => $username,
            'displayName' => (string) ($payload['name'] ?? $username),
            'avatarUrl' => isset($payload['avatar']) && $payload['avatar'] !== '' ? (string) $payload['avatar'] : null,
            'profileUrl' => (string) ($payload['url'] ?? 'https://www.chess.com/member/'.$username),
            'countryFlag' => $this->countryCodeToFlag($countryCode && strlen($countryCode) === 2 ? $countryCode : null),
            'league' => isset($payload['league']) ? (string) $payload['league'] : null,
            'title' => isset($payload['title']) ? (string) $payload['title'] : null,
        ];
    }

    /**
     * Fetch Chess.com player stats JSON payload.
     *
     * @return array<string, mixed>
     */
    private function fetchStatsPayload(string $normalizedUsername): array
    {
        $response = $this->requestChessCom(
            'https://api.chess.com/pub/player/'.rawurlencode($normalizedUsername).'/stats',
        );

        if ($response === null || ! $response->successful()) {
            return [];
        }

        /** @var array<string, mixed> $payload */
        $payload = $response->json() ?? [];

        return $payload;
    }

    /**
     * Extract current rating, peak rating, and W/D/L record per chess mode.
     *
     * @param  array<string, mixed>  $stats
     * @return array<string, array<string, mixed>>
     */
    private function extractModeStats(array $stats): array
    {
        $result = [];

        foreach (self::MODES as $mode) {
            $key = self::STAT_KEYS[$mode];
            $bucket = is_array($stats[$key] ?? null) ? $stats[$key] : [];
            $last = is_array($bucket['last'] ?? null) ? $bucket['last'] : [];
            $best = is_array($bucket['best'] ?? null) ? $bucket['best'] : [];
            $record = is_array($bucket['record'] ?? null) ? $bucket['record'] : [];

            $current = isset($last['rating']) ? (int) $last['rating'] : null;
            $peak = isset($best['rating']) ? (int) $best['rating'] : $current;
            $wins = (int) ($record['win'] ?? 0);
            $losses = (int) ($record['loss'] ?? 0);
            $draws = (int) ($record['draw'] ?? 0);
            $games = $wins + $losses + $draws;
            $winrate = $games > 0 ? round(($wins / $games) * 100, 1) : null;

            $result[$mode] = [
                'mode' => $mode,
                'label' => self::MODE_LABELS[$mode],
                'rating' => $current,
                'peak' => $peak,
                'wins' => $wins,
                'losses' => $losses,
                'draws' => $draws,
                'games' => $games,
                'winrate' => $winrate,
            ];
        }

        return $result;
    }

    /**
     * Extract highest tactics/puzzle rating from Chess.com stats.
     *
     * @param  array<string, mixed>  $stats
     */
    private function extractTacticsPeak(array $stats): ?int
    {
        $tactics = is_array($stats['tactics'] ?? null) ? $stats['tactics'] : [];
        $highest = is_array($tactics['highest'] ?? null) ? $tactics['highest'] : [];

        return isset($highest['rating']) ? (int) $highest['rating'] : null;
    }

    /**
     * Fetch recent games and 1-year daily activity buckets from Chess.com monthly archives.
     * Adapted directly from personal-chess-app ChessPlatformService::fetchChessComGamesAndActivity.
     *
     * @return array{
     *     recent_games: array<int, array<string, mixed>>,
     *     daily_activities: array<string, array<string, int|null>>
     * }
     */
    private function fetchChessComGamesAndActivity(string $normalizedUsername, int $recentLimit = 5): array
    {
        $archivesRes = $this->requestChessCom(
            'https://api.chess.com/pub/player/'.rawurlencode($normalizedUsername).'/games/archives',
        );

        if ($archivesRes === null || ! $archivesRes->successful()) {
            return ['recent_games' => [], 'daily_activities' => []];
        }

        /** @var array<int, string> $archives */
        $archives = $archivesRes->json('archives') ?? [];
        if ($archives === []) {
            return ['recent_games' => [], 'daily_activities' => []];
        }

        $today = CarbonImmutable::today(config('app.timezone'));
        $heatmapStart = $today->startOfWeek(CarbonInterface::SUNDAY)->subWeeks(52);
        $targetArchives = $this->selectChessComArchives($archives, $heatmapStart);

        $recentGames = [];
        $dailyActivities = [];
        $latestTsByDateMode = [];
        $windowStartTs = $heatmapStart->startOfDay()->timestamp;
        $windowEndTs = max($today->endOfDay()->timestamp, time() + 86400);

        for ($i = count($targetArchives) - 1; $i >= 0; $i--) {
            $archiveUrl = (string) $targetArchives[$i];
            $response = $this->requestChessCom($archiveUrl);

            if ($response !== null && $response->status() === 429) {
                usleep(300000);
                $response = $this->requestChessCom($archiveUrl);
            }

            if ($response === null || ! $response->successful()) {
                continue;
            }

            /** @var array<int, array<string, mixed>> $monthGames */
            $monthGames = $response->json('games') ?? [];

            foreach (array_reverse($monthGames) as $rawGame) {
                if (! is_array($rawGame)) {
                    continue;
                }

                if (count($recentGames) < $recentLimit) {
                    $normalizedGame = $this->normalizeChessComGame($rawGame, $normalizedUsername);
                    if ($normalizedGame !== null) {
                        $recentGames[] = $normalizedGame;
                    }
                }

                $this->accumulateChessComDailyActivity(
                    $dailyActivities,
                    $latestTsByDateMode,
                    $rawGame,
                    $normalizedUsername,
                    $windowStartTs,
                    $windowEndTs,
                );
            }
        }

        ksort($dailyActivities);

        return [
            'recent_games' => $recentGames,
            'daily_activities' => $dailyActivities,
        ];
    }

    /**
     * Select Chess.com archive URLs covering the 1-year heatmap window plus at least the latest 2 months.
     *
     * @param  array<int, string>  $archives
     * @return array<int, string>
     */
    private function selectChessComArchives(array $archives, CarbonImmutable $heatmapStart): array
    {
        $startMonth = $heatmapStart->startOfMonth();
        $latestTwo = array_slice($archives, -2);
        $selected = [];

        foreach ($archives as $url) {
            if (in_array($url, $latestTwo, true)) {
                $selected[] = $url;

                continue;
            }

            if (preg_match('#/(\d{4})/(\d{2})/?$#', (string) $url, $matches)) {
                $archiveMonth = CarbonImmutable::createFromDate((int) $matches[1], (int) $matches[2], 1)->startOfMonth();
                if ($archiveMonth->greaterThanOrEqualTo($startMonth)) {
                    $selected[] = $url;
                }
            }
        }

        return array_values(array_unique($selected));
    }

    /**
     * Add a single Chess.com game to daily activity buckets.
     *
     * @param  array<string, array<string, int|null>>  $buckets
     * @param  array<string, array<string, int>>  $latestTsByDateMode
     * @param  array<string, mixed>  $rawGame
     */
    private function accumulateChessComDailyActivity(
        array &$buckets,
        array &$latestTsByDateMode,
        array $rawGame,
        string $normalizedUsername,
        int $windowStartTs,
        int $windowEndTs,
    ): void {
        $endTime = (int) ($rawGame['end_time'] ?? 0);
        if ($endTime < $windowStartTs || $endTime > $windowEndTs) {
            return;
        }

        $white = is_array($rawGame['white'] ?? null) ? $rawGame['white'] : [];
        $black = is_array($rawGame['black'] ?? null) ? $rawGame['black'] : [];

        $isWhite = strtolower((string) ($white['username'] ?? '')) === $normalizedUsername;
        $isBlack = strtolower((string) ($black['username'] ?? '')) === $normalizedUsername;

        if (! $isWhite && ! $isBlack) {
            return;
        }

        $dateKey = CarbonImmutable::createFromTimestamp($endTime, config('app.timezone'))->toDateString();

        if (! isset($buckets[$dateKey])) {
            $buckets[$dateKey] = [
                'games_count' => 0,
                'wins_count' => 0,
                'draws_count' => 0,
                'losses_count' => 0,
                'rapid_count' => 0,
                'blitz_count' => 0,
                'bullet_count' => 0,
                'classic_count' => 0,
                'rapid_rating' => null,
                'blitz_rating' => null,
                'bullet_rating' => null,
                'classic_rating' => null,
            ];
        }

        $buckets[$dateKey]['games_count']++;

        $rawResult = (string) ($isWhite ? ($white['result'] ?? '') : ($black['result'] ?? ''));
        $outcome = $this->normalizeChessComResult($rawResult);
        match ($outcome) {
            'win' => $buckets[$dateKey]['wins_count']++,
            'draw' => $buckets[$dateKey]['draws_count']++,
            default => $buckets[$dateKey]['losses_count']++,
        };

        $timeClass = (string) ($rawGame['time_class'] ?? '');
        if ($timeClass === 'daily') {
            $timeClass = 'classic';
        }

        $column = "{$timeClass}_count";
        if (isset($buckets[$dateKey][$column])) {
            $buckets[$dateKey][$column]++;
        }

        $ratingColumn = "{$timeClass}_rating";
        $playerRating = (int) ($isWhite ? ($white['rating'] ?? 0) : ($black['rating'] ?? 0));
        if (
            array_key_exists($ratingColumn, $buckets[$dateKey])
            && $playerRating > 0
            && $endTime >= ($latestTsByDateMode[$dateKey][$timeClass] ?? -1)
        ) {
            $latestTsByDateMode[$dateKey][$timeClass] = $endTime;
            $buckets[$dateKey][$ratingColumn] = $playerRating;
        }
    }

    /**
     * Normalize a raw Chess.com game object from the player's perspective.
     *
     * @param  array<string, mixed>  $rawGame
     * @return array<string, mixed>|null
     */
    private function normalizeChessComGame(array $rawGame, string $normalizedUsername): ?array
    {
        $white = is_array($rawGame['white'] ?? null) ? $rawGame['white'] : [];
        $black = is_array($rawGame['black'] ?? null) ? $rawGame['black'] : [];

        $isWhite = strtolower((string) ($white['username'] ?? '')) === $normalizedUsername;
        $isBlack = strtolower((string) ($black['username'] ?? '')) === $normalizedUsername;

        if (! $isWhite && ! $isBlack) {
            return null;
        }

        $rawResult = (string) ($isWhite ? ($white['result'] ?? '') : ($black['result'] ?? ''));
        $outcome = $this->normalizeChessComResult($rawResult);
        $resultCode = match ($outcome) {
            'win' => 'W',
            'draw' => 'D',
            default => 'L',
        };

        $timeClass = (string) ($rawGame['time_class'] ?? 'rapid');
        if ($timeClass === 'daily') {
            $timeClass = 'classic';
        }

        $opponent = $isWhite
            ? (string) ($black['username'] ?? 'Unknown')
            : (string) ($white['username'] ?? 'Unknown');
        $opponentRating = (int) ($isWhite ? ($black['rating'] ?? 0) : ($white['rating'] ?? 0));
        $pgn = (string) ($rawGame['pgn'] ?? '');

        return [
            'opponent' => $opponent,
            'opponentRating' => $opponentRating,
            'resultCode' => $resultCode,
            'timeClass' => $timeClass,
            'timeControl' => (string) ($rawGame['time_control'] ?? ''),
            'opening' => $this->extractOpeningNameFromUrl(isset($rawGame['eco']) ? (string) $rawGame['eco'] : null),
            'moves' => $this->estimateMovesCount($pgn),
            'endTime' => (int) ($rawGame['end_time'] ?? 0),
        ];
    }

    /**
     * Build overall W/D/L totals and percentage breakdown across all modes.
     *
     * @param  array<string, array<string, mixed>>  $ratings
     * @param  array<string, array<string, int|null>>  $dailyActivities
     * @return array<string, mixed>
     */
    private function buildSummary(array $ratings, array $dailyActivities): array
    {
        $wins = 0;
        $draws = 0;
        $losses = 0;

        foreach ($ratings as $modeStat) {
            $wins += (int) ($modeStat['wins'] ?? 0);
            $draws += (int) ($modeStat['draws'] ?? 0);
            $losses += (int) ($modeStat['losses'] ?? 0);
        }

        if (($wins + $draws + $losses) === 0) {
            foreach ($dailyActivities as $day) {
                $wins += (int) ($day['wins_count'] ?? 0);
                $draws += (int) ($day['draws_count'] ?? 0);
                $losses += (int) ($day['losses_count'] ?? 0);
            }
        }

        $totalGames = $wins + $draws + $losses;

        return [
            'totalGames' => $totalGames,
            'wins' => $wins,
            'draws' => $draws,
            'losses' => $losses,
            'winPct' => $totalGames > 0 ? round(($wins / $totalGames) * 100, 1) : 0.0,
            'drawPct' => $totalGames > 0 ? round(($draws / $totalGames) * 100, 1) : 0.0,
            'lossPct' => $totalGames > 0 ? round(($losses / $totalGames) * 100, 1) : 0.0,
        ];
    }

    /**
     * Build chronological W/D/L badges for up to 5 previous games.
     *
     * @param  array<int, array<string, mixed>>  $recentGames
     * @return array<int, string>
     */
    private function buildForm(array $recentGames): array
    {
        return array_values(array_reverse(array_map(
            fn (array $game): string => (string) ($game['resultCode'] ?? 'L'),
            $recentGames,
        )));
    }

    /**
     * Count consecutive unbeaten games starting from the most recent game.
     *
     * @param  array<int, array<string, mixed>>  $recentGames
     */
    private function calculateUnbeatenStreak(array $recentGames): int
    {
        $streak = 0;
        foreach ($recentGames as $game) {
            if (($game['resultCode'] ?? 'L') === 'L') {
                break;
            }
            $streak++;
        }

        return $streak;
    }

    /**
     * Format recent games for compact match history preview.
     *
     * @param  array<int, array<string, mixed>>  $recentGames
     * @return array<int, array<string, mixed>>
     */
    private function formatRecentMatches(array $recentGames): array
    {
        return array_map(function (array $game): array {
            $resultCode = (string) ($game['resultCode'] ?? 'L');
            $resultText = match ($resultCode) {
                'W' => 'WIN',
                'D' => 'DRAW',
                default => 'LOSS',
            };

            $modeLabel = ucfirst((string) ($game['timeClass'] ?: 'rapid'));
            $timeControl = (string) ($game['timeControl'] ?? '');
            if ($timeControl !== '') {
                $modeLabel .= ' '.$this->formatTimeControl($timeControl);
            }

            $moves = (int) ($game['moves'] ?? 0);

            return [
                'opponent' => 'vs '.(string) ($game['opponent'] ?? 'Unknown'),
                'rating' => ($game['opponentRating'] ?? 0) > 0 ? (string) $game['opponentRating'] : '—',
                'opening' => (string) ($game['opening'] !== '' ? $game['opening'] : 'Standard Chess'),
                'moves' => $moves > 0 ? "{$moves} moves" : 'Completed',
                'resultCode' => $resultCode,
                'resultText' => $resultText,
                'mode' => $modeLabel,
            ];
        }, $recentGames);
    }

    /**
     * Build the 53-week GitHub-style chess activity heatmap matching HomeDashboardService::buildActivityHeatmap.
     *
     * @param  array<string, array<string, int|null>>  $activitiesByDate
     * @return array<string, mixed>
     */
    private function buildActivityHeatmap(array $activitiesByDate): array
    {
        $today = CarbonImmutable::today();
        $startDate = $today->startOfWeek(CarbonInterface::SUNDAY)->subWeeks(52);

        $weeks = [];
        $monthLabels = [];
        $lastMonthIndex = -5;
        $totalGamesThisYear = 0;
        $totalGamesInWindow = 0;
        $totalWinsInWindow = 0;
        $weekdayTotals = [];

        for ($w = 0; $w < 53; $w++) {
            $weekStart = $startDate->addWeeks($w);
            $weekDays = [];
            $monthLabelForWeek = '';

            for ($d = 0; $d < 7; $d++) {
                $cellDate = $weekStart->addDays($d);
                $isFuture = $cellDate->isAfter($today);

                if (! $isFuture && $cellDate->day === 1 && ($w - $lastMonthIndex) >= 3) {
                    $monthLabelForWeek = $cellDate->format('M');
                    $lastMonthIndex = $w;
                } elseif ($w === 0 && $d === 0) {
                    $monthLabelForWeek = $cellDate->format('M');
                    $lastMonthIndex = 0;
                }

                if ($isFuture) {
                    $weekDays[] = ['future' => true];

                    continue;
                }

                $activity = $activitiesByDate[$cellDate->toDateString()] ?? null;
                $games = (int) ($activity['games_count'] ?? 0);

                if ($cellDate->year === $today->year) {
                    $totalGamesThisYear += $games;
                }

                $totalGamesInWindow += $games;
                $totalWinsInWindow += (int) ($activity['wins_count'] ?? 0);

                $weekday = $cellDate->format('l');
                $weekdayTotals[$weekday] = ($weekdayTotals[$weekday] ?? 0) + $games;

                $level = match (true) {
                    $games === 0 => 0,
                    $games <= 2 => 1,
                    $games <= 5 => 2,
                    $games <= 9 => 3,
                    default => 4,
                };

                $weekDays[] = [
                    'future' => false,
                    'date' => $cellDate->format('M j, Y'),
                    'games' => $games,
                    'level' => $level,
                ];
            }

            $weeks[] = $weekDays;
            $monthLabels[] = $monthLabelForWeek;
        }

        $currentStreak = $this->calculateDailyStreak($activitiesByDate, $today, $startDate);

        $winrate = $totalGamesInWindow > 0
            ? number_format(($totalWinsInWindow / $totalGamesInWindow) * 100, 1).'%'
            : '—';

        $mostActiveLabel = 'No activity yet';
        if ($weekdayTotals !== []) {
            arsort($weekdayTotals);
            $topDay = (string) array_key_first($weekdayTotals);
            $topGames = $weekdayTotals[$topDay] ?? 0;
            if ($topGames > 0) {
                $unit = $topGames === 1 ? 'game' : 'games';
                $mostActiveLabel = "{$topDay} ({$topGames} {$unit})";
            }
        }

        return [
            'currentStreak' => $currentStreak,
            'totalGamesThisYear' => $totalGamesThisYear,
            'winrate' => $winrate,
            'mostActiveLabel' => $mostActiveLabel,
            'weeks' => $weeks,
            'monthLabels' => $monthLabels,
        ];
    }

    /**
     * Count consecutive days with at least one played game ending today or yesterday.
     *
     * @param  array<string, array<string, int|null>>  $activitiesByDate
     */
    private function calculateDailyStreak(
        array $activitiesByDate,
        CarbonImmutable $today,
        CarbonImmutable $startDate,
    ): int {
        $todayCount = (int) ($activitiesByDate[$today->toDateString()]['games_count'] ?? 0);
        $cursor = $todayCount > 0 ? $today : $today->subDay();
        $streak = 0;

        while (! $cursor->isBefore($startDate)) {
            $count = (int) ($activitiesByDate[$cursor->toDateString()]['games_count'] ?? 0);
            if ($count <= 0) {
                break;
            }

            $streak++;
            $cursor = $cursor->subDay();
        }

        return $streak;
    }

    /**
     * Send an HTTP GET request to Chess.com PubAPI with the required User-Agent header.
     */
    private function requestChessCom(string $url): ?Response
    {
        $email = trim((string) config('services.chess.contact_email', 'info@tirtanusa.dev'));
        $sanitizedEmail = str_replace(["\r", "\n"], '', $email);

        try {
            return Http::withHeaders([
                'Accept' => 'application/json',
                'User-Agent' => "portfolio-app/1.0 ({$sanitizedEmail})",
            ])->timeout(8)->get($url);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Map Chess.com game result string to win/draw/loss.
     */
    private function normalizeChessComResult(string $result): string
    {
        return match ($result) {
            'win' => 'win',
            'agreed', 'repetition', 'stalemate', 'insufficient', '50move', 'timevsinsufficient' => 'draw',
            default => 'loss',
        };
    }

    /**
     * Convert a Chess.com ECO URL slug into a readable opening name.
     */
    private function extractOpeningNameFromUrl(?string $url): string
    {
        if ($url === null || $url === '') {
            return '';
        }

        $slug = basename(parse_url($url, PHP_URL_PATH) ?: '');
        if ($slug === '') {
            return '';
        }

        $cleaned = preg_replace('/-\d+\..*$/', '', $slug) ?? $slug;

        return str_replace('-', ' ', $cleaned);
    }

    /**
     * Estimate full-move count from a PGN string.
     */
    private function estimateMovesCount(string $pgn): int
    {
        if ($pgn === '') {
            return 0;
        }

        $body = preg_replace('/^\s*\[[^\r\n]*\]\s*$/m', '', $pgn) ?? $pgn;
        $body = preg_replace('/\[[^\]]*\]/', '', $body) ?? $body;
        $body = preg_replace('/\{[^}]*\}/', ' ', $body) ?? $body;

        $tokens = preg_split('/\s+/', trim($body)) ?: [];
        $plies = count(array_filter(
            $tokens,
            fn (string $t): bool => $t !== ''
                && ! preg_match('/^\d+\.+$/', $t)
                && ! in_array($t, ['1-0', '0-1', '1/2-1/2', '*'], true),
        ));

        return (int) ceil($plies / 2);
    }

    /**
     * Format raw seconds time control (e.g. "600" -> "10m", "180+2" -> "3+2").
     */
    private function formatTimeControl(string $timeControl): string
    {
        if (str_contains($timeControl, '+')) {
            [$base, $inc] = explode('+', $timeControl, 2);
            if (is_numeric($base)) {
                $mins = (int) round(((int) $base) / 60);

                return ($mins > 0 ? $mins : $base).'+'.$inc;
            }
        }

        if (is_numeric($timeControl)) {
            $seconds = (int) $timeControl;
            if ($seconds >= 60) {
                return ((int) round($seconds / 60)).'m';
            }

            return $seconds.'s';
        }

        return $timeControl;
    }

    /**
     * Convert a 2-letter ISO country code into an emoji flag.
     */
    private function countryCodeToFlag(?string $countryCode): string
    {
        if ($countryCode === null || strlen($countryCode) !== 2) {
            return '';
        }

        $upper = strtoupper($countryCode);
        $first = mb_chr(127397 + ord($upper[0]));
        $second = mb_chr(127397 + ord($upper[1]));

        return ($first && $second) ? $first.$second : '';
    }

    /**
     * Fallback empty Chess.com stats payload when offline or unreachable.
     *
     * @return array<string, mixed>
     */
    private function emptyStats(string $username): array
    {
        $ratings = [];
        foreach (self::MODES as $mode) {
            $ratings[$mode] = [
                'mode' => $mode,
                'label' => self::MODE_LABELS[$mode],
                'rating' => null,
                'peak' => null,
                'wins' => 0,
                'losses' => 0,
                'draws' => 0,
                'games' => 0,
                'winrate' => null,
            ];
        }

        return [
            'available' => false,
            'platform' => 'Chess.com',
            'profile' => [
                'username' => $username,
                'displayName' => $username,
                'avatarUrl' => null,
                'profileUrl' => $username !== '' ? 'https://www.chess.com/member/'.rawurlencode($username) : 'https://www.chess.com',
                'countryFlag' => '',
                'league' => null,
                'title' => null,
            ],
            'ratings' => $ratings,
            'tacticsPeak' => null,
            'summary' => [
                'totalGames' => 0,
                'wins' => 0,
                'draws' => 0,
                'losses' => 0,
                'winPct' => 0.0,
                'drawPct' => 0.0,
                'lossPct' => 0.0,
            ],
            'form' => [],
            'unbeatenStreak' => 0,
            'recentMatches' => [],
            'heatmap' => $this->buildActivityHeatmap([]),
        ];
    }
}
