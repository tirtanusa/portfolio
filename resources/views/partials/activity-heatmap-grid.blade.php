@php
    $intensityClasses = [
        0 => 'bg-secondary',
        1 => 'bg-[#00df50]/25',
        2 => 'bg-[#00df50]/50',
        3 => 'bg-[#00df50]/75',
        4 => 'bg-accents',
    ];
    $dayLabels = [
        0 => '',
        1 => 'Mon',
        2 => '',
        3 => 'Wed',
        4 => '',
        5 => 'Fri',
        6 => '',
    ];
@endphp

<div class="overflow-x-auto projects-scrollbar pb-2">
  <div class="inline-block min-w-full">
    <div class="flex items-center gap-[3px] pl-8 mb-1.5">
      @foreach ($monthLabels as $monthLabel)
        <div class="w-[11px] shrink-0 text-[10px] text-gray-400 font-contentFont leading-none overflow-visible whitespace-nowrap">
          {{ $monthLabel }}
        </div>
      @endforeach
    </div>

    <div class="flex items-start gap-2">
      <div class="flex flex-col gap-[3px] shrink-0 w-6 pt-[1px]">
        @foreach ($dayLabels as $label)
          <div class="h-[11px] text-[10px] text-gray-500 font-contentFont leading-[11px]">{{ $label }}</div>
        @endforeach
      </div>

      <div class="flex gap-[3px]">
        @foreach ($weeks as $week)
          <div class="flex flex-col gap-[3px] shrink-0">
            @foreach ($week as $cell)
              @if (! empty($cell['future']))
                <div class="w-[11px] h-[11px]"></div>
              @else
                @php
                  $value = (int) ($cell[$valueKey] ?? 0);
                  $labelUnit = $value === 1 ? $singularUnit : $pluralUnit;
                  $levelClass = $intensityClasses[$cell['level'] ?? 0] ?? $intensityClasses[0];
                @endphp
                <div
                  class="w-[11px] h-[11px] rounded-[2px] {{ $levelClass }} transition-transform duration-150 hover:scale-125"
                  title="{{ $value }} {{ $labelUnit }} on {{ $cell['date'] }}"></div>
              @endif
            @endforeach
          </div>
        @endforeach
      </div>
    </div>
  </div>
</div>

<div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-400 font-contentFont">
  <span>{{ $footerText }}</span>

  <div class="flex items-center gap-1.5">
    <span>Less</span>
    @foreach ($intensityClasses as $levelClass)
      <span class="w-[10px] h-[10px] rounded-[2px] {{ $levelClass }}"></span>
    @endforeach
    <span>More</span>
  </div>
</div>
