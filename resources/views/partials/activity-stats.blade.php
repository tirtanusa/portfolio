@php
    $chessHeatmap = $chessStats['heatmap'];
@endphp

<div class="flex flex-wrap items-center justify-between gap-3 scroll-mt-6" id="activity-stats">
  <div class="flex nav-badge gap-2">
    <i data-lucide="flame" class="w-4 h-4"></i>
    <p>Activity</p>
  </div>

  <div class="bg-secondary rounded-full p-1 inline-flex items-center gap-1" role="tablist" aria-label="Activity stats switcher">
    <button
      type="button"
      role="tab"
      aria-selected="true"
      data-stats-tab="github"
      onclick="switchStatsTab('github')"
      class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-headerFont font-semibold transition-colors duration-200 cursor-pointer bg-accents text-black">
      <i data-lucide="github" class="w-3.5 h-3.5"></i>
      <span>GitHub</span>
    </button>

    <button
      type="button"
      role="tab"
      aria-selected="false"
      data-stats-tab="chess"
      onclick="switchStatsTab('chess')"
      class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-headerFont font-semibold transition-colors duration-200 cursor-pointer text-gray-300 hover:text-white">
      <i data-lucide="crown" class="w-3.5 h-3.5"></i>
      <span>Chess.com</span>
    </button>
  </div>
</div>

<div class="border border-secondary rounded-xl p-4 sm:p-5">
  <!-- GitHub Panel -->
  <div data-stats-panel="github" class="flex flex-col gap-4">
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
      <div class="bg-secondary/40 border border-secondary rounded-lg p-3">
        <p class="text-gray-400 text-[11px] uppercase tracking-wider">Last Year</p>
        <p class="text-white font-headerFont font-bold text-lg sm:text-xl mt-0.5">{{ number_format($githubStats['totalContributions']) }}</p>
        <p class="text-gray-400 text-[11px]">contributions</p>
      </div>

      <div class="bg-secondary/40 border border-secondary rounded-lg p-3">
        <p class="text-gray-400 text-[11px] uppercase tracking-wider">Current Streak</p>
        <p class="text-accents font-headerFont font-bold text-lg sm:text-xl mt-0.5">{{ $githubStats['currentStreak'] }}d</p>
        <p class="text-gray-400 text-[11px]">consecutive days</p>
      </div>

      <div class="bg-secondary/40 border border-secondary rounded-lg p-3">
        <p class="text-gray-400 text-[11px] uppercase tracking-wider">Longest Streak</p>
        <p class="text-white font-headerFont font-bold text-lg sm:text-xl mt-0.5">{{ $githubStats['longestStreak'] }}d</p>
        <p class="text-gray-400 text-[11px]">best run</p>
      </div>

      <div class="bg-secondary/40 border border-secondary rounded-lg p-3">
        <p class="text-gray-400 text-[11px] uppercase tracking-wider">Most Active</p>
        <p class="text-white font-headerFont font-bold text-xs sm:text-sm mt-1 leading-snug">{{ $githubStats['mostActiveLabel'] }}</p>
      </div>
    </div>

    @include('partials.activity-heatmap-grid', [
        'monthLabels' => $githubStats['monthLabels'],
        'weeks' => $githubStats['weeks'],
        'valueKey' => 'count',
        'singularUnit' => 'contribution',
        'pluralUnit' => 'contributions',
        'footerText' => $githubStats['available']
            ? $githubStats['activeDays'].' active days recorded in the last year'
            : 'Unable to load live GitHub contributions right now.',
    ])
  </div>

  <!-- Chess.com Panel -->
  <div data-stats-panel="chess" class="hidden flex-col gap-4">
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
      @foreach ($chessStats['ratings'] as $modeStat)
        <div class="bg-secondary/40 border border-secondary rounded-lg p-3 flex flex-col justify-between">
          <div>
            <p class="text-gray-400 text-[11px] uppercase tracking-wider">{{ $modeStat['label'] }}</p>
            <p class="text-white font-headerFont font-bold text-xl sm:text-2xl mt-0.5">
              {{ $modeStat['rating'] ?? '—' }}
            </p>
          </div>

          <div class="mt-2 pt-2 border-t border-secondary/80 text-[11px] font-contentFont">
            @if ($modeStat['rating'] !== null)
              <p class="text-accents">Peak: {{ $modeStat['peak'] }}</p>
              <p class="text-gray-400">{{ $modeStat['wins'] }}W / {{ $modeStat['draws'] }}D / {{ $modeStat['losses'] }}L</p>
            @else
              <p class="text-gray-500">Unrated</p>
            @endif
          </div>
        </div>
      @endforeach
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-400 font-contentFont">
      <span>1-Year Activity</span>
      <div class="flex flex-wrap items-center gap-3">
        <span>Games: <strong class="text-white">{{ number_format($chessHeatmap['totalGamesThisYear']) }}</strong></span>
        <span>Streak: <strong class="text-accents">{{ $chessHeatmap['currentStreak'] }}d</strong></span>
        <span>Winrate: <strong class="text-white">{{ $chessHeatmap['winrate'] }}</strong></span>
      </div>
    </div>

    @include('partials.activity-heatmap-grid', [
        'monthLabels' => $chessHeatmap['monthLabels'],
        'weeks' => $chessHeatmap['weeks'],
        'valueKey' => 'games',
        'singularUnit' => 'game',
        'pluralUnit' => 'games',
        'footerText' => $chessStats['available']
            ? 'Most active: '.$chessHeatmap['mostActiveLabel']
            : 'Unable to load live Chess.com stats right now.',
    ])
  </div>
</div>
