<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GitHubStatsService
{
    /**
     * Fetch and format the 1-year GitHub contribution calendar for the configured user.
     *
     * @return array{
     *     available: bool,
     *     username: string,
     *     profileUrl: string,
     *     totalContributions: int,
     *     currentStreak: int,
     *     longestStreak: int,
     *     activeDays: int,
     *     mostActiveLabel: string,
     *     weeks: array<int, array<int, array<string, mixed>>>,
     *     monthLabels: array<int, string>
     * }
     */
    public function getContributionStats(?string $username = null): array
    {
        $username = trim((string) ($username ?? config('services.github.username', 'tirtanusa')));
        if ($username === '') {
            return $this->emptyStats('');
        }

        $cacheKey = 'github_contribution_stats_'.strtolower($username);
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ($cached['available'] ?? false) === true) {
            return $cached;
        }

        $stats = $this->fetchFromContributionsEndpoint($username);

        if ($stats['available']) {
            $ttl = max(60, (int) config('services.github.cache_ttl', 1800));
            Cache::put($cacheKey, $stats, now()->addSeconds($ttl));
        }

        return $stats;
    }

    /**
     * Fetch GitHub's public contributions calendar HTML fragment and build grid metrics.
     *
     * @return array<string, mixed>
     */
    private function fetchFromContributionsEndpoint(string $username): array
    {
        $url = 'https://github.com/users/'.rawurlencode($username).'/contributions';

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'portfolio-app/1.0',
                'Accept' => 'text/html',
            ])->timeout(8)->get($url);
        } catch (\Throwable) {
            return $this->emptyStats($username);
        }

        if (! $response->successful()) {
            return $this->emptyStats($username);
        }

        $html = $response->body();
        $daysByDate = $this->parseContributionCells($html);

        if ($daysByDate === []) {
            return $this->emptyStats($username);
        }

        $parsedTotal = null;
        if (preg_match('/([\d,]+)\s+contributions?\s+in\s+the\s+last\s+year/i', $html, $matches)) {
            $parsedTotal = (int) str_replace(',', '', $matches[1]);
        }

        return $this->buildCalendarPayload($username, $daysByDate, $parsedTotal);
    }

    /**
     * Parse individual contribution cells and matching tooltips from GitHub calendar HTML.
     *
     * @return array<string, array{count: int, level: int}>
     */
    private function parseContributionCells(string $html): array
    {
        if (trim($html) === '') {
            return [];
        }

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);
        $tooltips = [];

        foreach ($xpath->query('//tool-tip[@for]') ?: [] as $tipNode) {
            if ($tipNode instanceof DOMElement) {
                $forId = trim($tipNode->getAttribute('for'));
                if ($forId !== '') {
                    $tooltips[$forId] = trim($tipNode->textContent);
                }
            }
        }

        $days = [];
        foreach ($xpath->query('//td[@data-date and @data-level]') ?: [] as $tdNode) {
            if (! $tdNode instanceof DOMElement) {
                continue;
            }

            $date = trim($tdNode->getAttribute('data-date'));
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                continue;
            }

            $level = max(0, min(4, (int) $tdNode->getAttribute('data-level')));
            $cellId = trim($tdNode->getAttribute('id'));
            $tooltip = $cellId !== '' ? ($tooltips[$cellId] ?? '') : '';

            $count = 0;
            if (preg_match('/^([\d,]+)\s+contribution/i', $tooltip, $countMatch)) {
                $count = (int) str_replace(',', '', $countMatch[1]);
            } elseif ($level > 0 && $tooltip === '') {
                $count = $level;
            }

            $days[$date] = [
                'count' => $count,
                'level' => $level,
            ];
        }

        ksort($days);

        return $days;
    }

    /**
     * Build a 53-week Sunday-to-Saturday heatmap grid and streak KPIs.
     *
     * @param  array<string, array{count: int, level: int}>  $daysByDate
     * @return array<string, mixed>
     */
    private function buildCalendarPayload(string $username, array $daysByDate, ?int $parsedTotal): array
    {
        $dates = array_keys($daysByDate);
        $latestDate = CarbonImmutable::parse((string) end($dates));
        $today = CarbonImmutable::today()->greaterThan($latestDate) ? CarbonImmutable::today() : $latestDate;
        $firstRecordedDate = CarbonImmutable::parse((string) reset($dates));
        $startDate = $firstRecordedDate->startOfWeek(CarbonInterface::SUNDAY);
        $endDate = $today->endOfWeek(CarbonInterface::SATURDAY);

        $weeks = [];
        $monthLabels = [];
        $lastMonthIndex = -5;
        $summedCount = 0;
        $activeDays = 0;
        $longestStreak = 0;
        $runningStreak = 0;
        $weekdayTotals = [];

        $cursorWeek = $startDate;
        $weekIndex = 0;

        while (! $cursorWeek->isAfter($endDate) && $weekIndex < 54) {
            $weekDays = [];
            $monthLabelForWeek = '';

            for ($d = 0; $d < 7; $d++) {
                $cellDate = $cursorWeek->addDays($d);
                $dateKey = $cellDate->toDateString();
                $isFuture = $cellDate->isAfter($latestDate);

                if (! $isFuture && $cellDate->day === 1 && ($weekIndex - $lastMonthIndex) >= 3) {
                    $monthLabelForWeek = $cellDate->format('M');
                    $lastMonthIndex = $weekIndex;
                } elseif ($weekIndex === 0 && $d === 0) {
                    $monthLabelForWeek = $cellDate->format('M');
                    $lastMonthIndex = 0;
                }

                if ($isFuture || ! isset($daysByDate[$dateKey])) {
                    $weekDays[] = ['future' => true];

                    continue;
                }

                $count = $daysByDate[$dateKey]['count'];
                $level = $daysByDate[$dateKey]['level'];
                $summedCount += $count;

                if ($count > 0) {
                    $activeDays++;
                    $runningStreak++;
                    $longestStreak = max($longestStreak, $runningStreak);
                } else {
                    $runningStreak = 0;
                }

                $weekday = $cellDate->format('l');
                $weekdayTotals[$weekday] = ($weekdayTotals[$weekday] ?? 0) + $count;

                $weekDays[] = [
                    'future' => false,
                    'date' => $cellDate->format('M j, Y'),
                    'count' => $count,
                    'level' => $level,
                ];
            }

            $weeks[] = $weekDays;
            $monthLabels[] = $monthLabelForWeek;
            $cursorWeek = $cursorWeek->addWeek();
            $weekIndex++;
        }

        $currentStreak = $this->calculateCurrentStreak($daysByDate, $latestDate, $firstRecordedDate);
        $mostActiveLabel = $this->resolveMostActiveDay($weekdayTotals);

        return [
            'available' => true,
            'username' => $username,
            'profileUrl' => 'https://github.com/'.rawurlencode($username),
            'totalContributions' => $parsedTotal ?? $summedCount,
            'currentStreak' => $currentStreak,
            'longestStreak' => $longestStreak,
            'activeDays' => $activeDays,
            'mostActiveLabel' => $mostActiveLabel,
            'weeks' => $weeks,
            'monthLabels' => $monthLabels,
        ];
    }

    /**
     * Count consecutive active days ending today or yesterday relative to the latest calendar cell.
     *
     * @param  array<string, array{count: int, level: int}>  $daysByDate
     */
    private function calculateCurrentStreak(
        array $daysByDate,
        CarbonImmutable $latestDate,
        CarbonImmutable $startDate,
    ): int {
        $latestCount = $daysByDate[$latestDate->toDateString()]['count'] ?? 0;
        $cursor = $latestCount > 0 ? $latestDate : $latestDate->subDay();
        $streak = 0;

        while (! $cursor->isBefore($startDate)) {
            $count = $daysByDate[$cursor->toDateString()]['count'] ?? 0;
            if ($count <= 0) {
                break;
            }

            $streak++;
            $cursor = $cursor->subDay();
        }

        return $streak;
    }

    /**
     * Determine the weekday with the highest total contributions.
     *
     * @param  array<string, int>  $weekdayTotals
     */
    private function resolveMostActiveDay(array $weekdayTotals): string
    {
        if ($weekdayTotals === []) {
            return 'No activity yet';
        }

        arsort($weekdayTotals);
        $topDay = (string) array_key_first($weekdayTotals);
        $topCount = $weekdayTotals[$topDay] ?? 0;

        if ($topCount <= 0) {
            return 'No activity yet';
        }

        $unit = $topCount === 1 ? 'contribution' : 'contributions';

        return "{$topDay} ({$topCount} {$unit})";
    }

    /**
     * Fallback empty GitHub calendar payload when the endpoint is unavailable.
     *
     * @return array<string, mixed>
     */
    private function emptyStats(string $username): array
    {
        $today = CarbonImmutable::today();
        $startDate = $today->startOfWeek(CarbonInterface::SUNDAY)->subWeeks(52);
        $weeks = [];
        $monthLabels = [];
        $lastMonthIndex = -5;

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

                $weekDays[] = $isFuture
                    ? ['future' => true]
                    : [
                        'future' => false,
                        'date' => $cellDate->format('M j, Y'),
                        'count' => 0,
                        'level' => 0,
                    ];
            }

            $weeks[] = $weekDays;
            $monthLabels[] = $monthLabelForWeek;
        }

        return [
            'available' => false,
            'username' => $username,
            'profileUrl' => $username !== '' ? 'https://github.com/'.rawurlencode($username) : 'https://github.com',
            'totalContributions' => 0,
            'currentStreak' => 0,
            'longestStreak' => 0,
            'activeDays' => 0,
            'mostActiveLabel' => 'Unavailable offline',
            'weeks' => $weeks,
            'monthLabels' => $monthLabels,
        ];
    }
}
