@php
  $runsList = is_array($runsRaw) ? $runsRaw : [];
  usort($runsList, fn ($a, $b) => ($a['period'] ?? 0) <=> ($b['period'] ?? 0));

  $hasCurrentPeriod = isset($currentPeriod) && $currentPeriod !== null;
  $totalWeeks = count($runsList);
  $positions = array_filter(array_column($runsList, 'position'), fn ($p) => is_numeric($p) && $p > 0);
  $peakPos = !empty($positions) ? min($positions) : null;
  $weeksAtPeak = $peakPos !== null ? count(array_filter($positions, fn ($p) => $p == $peakPos)) : 0;

  $formatDate = function (?string $dateStr, string $fmt = 'd M Y'): ?string {
      if (empty($dateStr)) {
          return null;
      }
      try {
          return \Carbon\Carbon::parse($dateStr)->format($fmt);
      } catch (\Throwable $e) {
          return $dateStr;
      }
  };

  $debutDate = $totalWeeks > 0 ? $formatDate($runsList[0]['chart_date'] ?? null, 'M Y') : null;

  // Group into consecutive runs (stints)
  $stints = [];
  $currentStint = [];
  $prevPeriod = null;

  foreach ($runsList as $entry) {
      $period = $entry['period'] ?? null;
      if ($prevPeriod !== null && $period !== null && ($period - $prevPeriod) > 1) {
          if (!empty($currentStint)) {
              $stints[] = $currentStint;
          }
          $currentStint = [];
      }
      $currentStint[] = $entry;
      $prevPeriod = $period;
  }
  if (!empty($currentStint)) {
      $stints[] = $currentStint;
  }

  $stintCount = count($stints);

  // Build SVG trajectory coordinates (chronological left-to-right, #1 at top, #20 at bottom)
  $svgWidth = 640;
  $svgHeight = 132;
  $padLeft = 30;
  $padRight = 14;
  $padTop = 16;
  $padBottom = 18;
  $plotW = $svgWidth - $padLeft - $padRight;
  $plotH = $svgHeight - $padTop - $padBottom;

  // Total X slots: each week = 1 slot, each gap between stints = 1.35 slots
  $gapWeight = 1.35;
  $totalSlots = max(1, ($totalWeeks - 1) + max(0, $stintCount - 1) * $gapWeight);

  $svgStints = [];
  $gapLines = [];
  $currentPointCoord = null;
  $slotCursor = 0.0;
  $prevEndCoord = null;

  foreach ($stints as $sIdx => $stint) {
      if ($sIdx > 0) {
          $slotCursor += $gapWeight;
      }

      $pts = [];
      $containsCurrent = false;

      foreach ($stint as $eIdx => $entry) {
          $pos = (int) ($entry['position'] ?? 20);
          $period = (int) ($entry['period'] ?? 0);
          $x = $totalWeeks === 1
              ? $padLeft + ($plotW / 2)
              : $padLeft + ($slotCursor / $totalSlots) * $plotW;
          $y = $padTop + ((max(1, min(20, $pos)) - 1) / 19) * $plotH;

          $isCurr = $hasCurrentPeriod && ($period === (int) $currentPeriod);
          $isPk = ($peakPos !== null && $pos === (int) $peakPos);

          if ($isCurr) {
              $containsCurrent = true;
              $currentPointCoord = ['x' => round($x, 1), 'y' => round($y, 1)];
          }

          $pts[] = [
              'x' => round($x, 1),
              'y' => round($y, 1),
              'pos' => $pos,
              'period' => $period,
              'date' => $formatDate($entry['chart_date'] ?? null, 'd M Y'),
              'is_current' => $isCurr,
              'is_peak' => $isPk,
          ];

          if ($eIdx < count($stint) - 1) {
              $slotCursor += 1.0;
          }
      }

      if ($prevEndCoord !== null && !empty($pts)) {
          $gapLines[] = [
              'x1' => $prevEndCoord['x'],
              'y1' => $prevEndCoord['y'],
              'x2' => $pts[0]['x'],
              'y2' => $pts[0]['y'],
          ];
      }

      if (!empty($pts)) {
          $prevEndCoord = $pts[count($pts) - 1];
      }

      $svgStints[] = [
          'points' => $pts,
          'contains_current' => $containsCurrent,
          'polyline' => implode(' ', array_map(fn ($p) => $p['x'] . ',' . $p['y'], $pts)),
      ];
  }

  // Order stints newest-first for the readable runs breakdown
  $stintsNewestFirst = [];
  foreach ($stints as $idx => $stint) {
      $stintPositions = array_column($stint, 'position');
      $stintPeak = !empty($stintPositions) ? min($stintPositions) : null;
      $first = $stint[0];
      $last = $stint[count($stint) - 1];
      $hasCurrent = false;
      foreach ($stint as $e) {
          if ($hasCurrentPeriod && (int) ($e['period'] ?? 0) === (int) $currentPeriod) {
              $hasCurrent = true;
              break;
          }
      }

      $startLabel = $formatDate($first['chart_date'] ?? null, 'd M Y');
      $endLabel = $formatDate($last['chart_date'] ?? null, 'd M Y');
      if ($startLabel && $endLabel) {
          $rangeLabel = count($stint) === 1 ? $startLabel : $startLabel . ' – ' . $endLabel;
      } else {
          $rangeLabel = count($stint) === 1
              ? 'Week ' . ($first['period'] ?? '')
              : 'Weeks ' . ($first['period'] ?? '') . '–' . ($last['period'] ?? '');
      }

      $stintsNewestFirst[] = [
          'number' => $idx + 1,
          'entries' => $stint,
          'weeks' => count($stint),
          'peak' => $stintPeak,
          'range_label' => $rangeLabel,
          'is_current_run' => $hasCurrent,
      ];
  }
  $stintsNewestFirst = array_reverse($stintsNewestFirst);
@endphp

@if ($totalWeeks > 0)
  <div class="border-t border-zinc-100 bg-zinc-50/70 px-4 sm:px-5 py-4 space-y-4">
    {{-- Summary strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
      <div class="rounded-lg bg-white px-3 py-2 ring-1 ring-black/[0.05]">
        <p class="text-[11px] font-medium text-zinc-400">Peak position</p>
        <p class="mt-0.5 flex items-baseline gap-1.5 font-display text-sm font-bold text-zinc-900 tabular-nums">
          <span>#{{ $peakPos }}</span>
          @if ($weeksAtPeak > 1)
            <span class="text-[11px] font-medium text-rose-500">×{{ $weeksAtPeak }}w</span>
          @endif
        </p>
      </div>

      <div class="rounded-lg bg-white px-3 py-2 ring-1 ring-black/[0.05]">
        <p class="text-[11px] font-medium text-zinc-400">Total on chart</p>
        <p class="mt-0.5 font-display text-sm font-bold text-zinc-900 tabular-nums">
          {{ $totalWeeks }} {{ $totalWeeks === 1 ? 'week' : 'weeks' }}
        </p>
      </div>

      <div class="rounded-lg bg-white px-3 py-2 ring-1 ring-black/[0.05]">
        <p class="text-[11px] font-medium text-zinc-400">Chart runs</p>
        <p class="mt-0.5 font-display text-sm font-bold text-zinc-900 tabular-nums">
          {{ $stintCount }} {{ $stintCount === 1 ? 'run' : 'runs' }}
        </p>
      </div>

      <div class="rounded-lg bg-white px-3 py-2 ring-1 ring-black/[0.05]">
        <p class="text-[11px] font-medium text-zinc-400">First charted</p>
        <p class="mt-0.5 font-display text-sm font-bold text-zinc-900 tabular-nums">
          {{ $debutDate ?? ('Week ' . ($runsList[0]['period'] ?? '1')) }}
        </p>
      </div>
    </div>

    {{-- Interactive Trajectory Graph --}}
    @if ($totalWeeks > 1)
      <div class="rounded-xl bg-white p-3.5 sm:p-4 ring-1 ring-black/[0.05]" data-chart-graph>
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
          <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
            Position over time
          </span>
          <div class="flex items-center gap-3 text-[11px] text-zinc-500">
            @if ($hasCurrentPeriod)
              <span class="inline-flex items-center gap-1.5">
                <span class="h-2 w-2 rounded-full bg-brand-500"></span>
                This week
              </span>
            @endif
            <span class="inline-flex items-center gap-1.5">
              <span class="h-2 w-2 rounded-full ring-2 ring-rose-400 bg-white"></span>
              Peak
            </span>
            @if ($stintCount > 1)
              <span class="inline-flex items-center gap-1.5">
                <span class="inline-block w-3 border-t border-dashed border-zinc-400"></span>
                Off chart
              </span>
            @endif
          </div>
        </div>

        <div class="relative">
          <div
            data-chart-tooltip
            data-visible="false"
            data-instant="false"
            class="ui-chart-tooltip absolute z-20 rounded-lg bg-zinc-900 px-2.5 py-1.5 text-center shadow-lg whitespace-nowrap"
          >
            <p data-tt-pos class="text-xs font-bold text-white tabular-nums leading-tight"></p>
            <p data-tt-meta class="text-[10px] text-zinc-400 tabular-nums leading-tight mt-0.5"></p>
          </div>

          <svg
            viewBox="0 0 {{ $svgWidth }} {{ $svgHeight }}"
            class="w-full h-32 sm:h-36 overflow-visible"
            role="img"
            aria-label="Chart position history from #1 to #20"
          >
            {{-- Horizontal gridlines at #1, #10, #20 --}}
            @foreach ([1 => $padTop, 10 => $padTop + (9 / 19) * $plotH, 20 => $padTop + $plotH] as $rankLabel => $gy)
              <line
                x1="{{ $padLeft }}"
                y1="{{ round($gy, 1) }}"
                x2="{{ $svgWidth - $padRight }}"
                y2="{{ round($gy, 1) }}"
                stroke="#f4f4f5"
                stroke-width="1"
              />
              <text
                x="{{ $padLeft - 6 }}"
                y="{{ round($gy + 3.5, 1) }}"
                text-anchor="end"
                fill="#a1a1aa"
                font-size="9.5"
                font-family="Inter, sans-serif"
              >#{{ $rankLabel }}</text>
            @endforeach

            {{-- Subtle vertical guide for currently viewed week --}}
            @if ($currentPointCoord)
              <line
                x1="{{ $currentPointCoord['x'] }}"
                y1="{{ $padTop - 4 }}"
                x2="{{ $currentPointCoord['x'] }}"
                y2="{{ $padTop + $plotH + 4 }}"
                stroke="#1db954"
                stroke-opacity="0.3"
                stroke-width="1"
                stroke-dasharray="2 2"
              />
            @endif

            {{-- Dashed connectors across off-chart gaps --}}
            @foreach ($gapLines as $gap)
              <line
                x1="{{ $gap['x1'] }}"
                y1="{{ $gap['y1'] }}"
                x2="{{ $gap['x2'] }}"
                y2="{{ $gap['y2'] }}"
                stroke="#d4d4d8"
                stroke-width="1.25"
                stroke-dasharray="3 3"
              />
            @endforeach

            {{-- Continuous polylines per stint --}}
            @foreach ($svgStints as $stint)
              @if (count($stint['points']) > 1)
                @php $isHighlightedStint = !$hasCurrentPeriod || $stint['contains_current']; @endphp
                <polyline
                  points="{{ $stint['polyline'] }}"
                  fill="none"
                  stroke="{{ $isHighlightedStint ? '#1db954' : '#71717a' }}"
                  stroke-width="{{ $isHighlightedStint ? '2.25' : '1.75' }}"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                />
              @endif
            @endforeach

            {{-- Interactive data points --}}
            @foreach ($svgStints as $stint)
              @php $isHighlightedStint = !$hasCurrentPeriod || $stint['contains_current']; @endphp
              @foreach ($stint['points'] as $pt)
                <a
                  href="{{ route('chart', [$user->spotify_id, $pt['period']]) }}"
                  aria-label="Week {{ $pt['period'] }}: position #{{ $pt['pos'] }}"
                >
                  @if ($pt['is_current'])
                    <circle
                      cx="{{ $pt['x'] }}"
                      cy="{{ $pt['y'] }}"
                      r="7"
                      fill="#1db954"
                      fill-opacity="0.18"
                    />
                  @endif

                  <circle
                    cx="{{ $pt['x'] }}"
                    cy="{{ $pt['y'] }}"
                    r="{{ $pt['is_current'] ? '4.2' : ($totalWeeks > 35 ? '2.8' : '3.4') }}"
                    fill="{{ $pt['is_current'] ? '#1db954' : '#ffffff' }}"
                    stroke="{{ $pt['is_current'] ? '#157c3b' : ($pt['is_peak'] ? '#f43f5e' : ($isHighlightedStint ? '#1db954' : '#71717a')) }}"
                    stroke-width="{{ $pt['is_peak'] && !$pt['is_current'] ? '2' : '1.75' }}"
                    class="ui-chart-point"
                    data-chart-point
                    data-pos="{{ $pt['pos'] }}"
                    data-week="{{ $pt['period'] }}"
                    data-date="{{ $pt['date'] ?? '' }}"
                    data-current="{{ $pt['is_current'] ? 'true' : 'false' }}"
                  />
                </a>
              @endforeach
            @endforeach
          </svg>
        </div>
      </div>
    @endif

    {{-- Grouped Runs Breakdown (newest first, capped to 3 visible by default) --}}
    <div class="space-y-2" data-runs-container>
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
          Runs breakdown
        </span>
        <span class="text-[11px] text-zinc-400">Click any week to jump</span>
      </div>

      @foreach ($stintsNewestFirst as $stintIndex => $stint)
        <div
          @if ($stintIndex >= 3) data-run-extra class="hidden rounded-xl bg-white px-3.5 py-2.5 ring-1 ring-black/[0.05]" @else class="rounded-xl bg-white px-3.5 py-2.5 ring-1 ring-black/[0.05]" @endif
        >
          <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
            <div class="flex items-center gap-2">
              <span class="text-xs font-semibold text-zinc-800">
                Run {{ $stint['number'] }}
              </span>
              @if ($stint['is_current_run'])
                <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-semibold text-brand-700">
                  Current
                </span>
              @endif
              <span class="text-xs text-zinc-400 tabular-nums">{{ $stint['range_label'] }}</span>
            </div>

            <div class="flex items-center gap-2.5 text-[11px] text-zinc-500 tabular-nums">
              <span>{{ $stint['weeks'] }}w</span>
              <span class="text-zinc-300">·</span>
              <span class="{{ $stint['peak'] === $peakPos ? 'font-semibold text-rose-500' : '' }}">
                Peak #{{ $stint['peak'] }}
              </span>
            </div>
          </div>

          <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
            @foreach ($stint['entries'] as $entry)
              @php
                $ePos = (int) ($entry['position'] ?? 0);
                $ePeriod = (int) ($entry['period'] ?? 0);
                $eDate = $formatDate($entry['chart_date'] ?? null, 'd M Y');
                $eIsCurr = $hasCurrentPeriod && ($ePeriod === (int) $currentPeriod);
                $eIsPeak = ($peakPos !== null && $ePos === (int) $peakPos);
              @endphp
              <a
                href="{{ route('chart', [$user->spotify_id, $ePeriod]) }}"
                title="#{{ $ePos }}{{ $eDate ? ' · ' . $eDate : '' }} (Week {{ $ePeriod }})"
                class="ui-pressable flex h-7 min-w-[1.75rem] shrink-0 items-center justify-center rounded-md px-1.5 text-xs font-semibold tabular-nums
                  {{ $eIsCurr
                    ? 'bg-brand-500 text-zinc-950 font-bold shadow-sm'
                    : ($eIsPeak
                      ? 'bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-200 hover:bg-rose-100'
                      : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200/80') }}"
              >
                {{ $ePos }}
              </a>
            @endforeach
          </div>
        </div>
      @endforeach

      @if (count($stintsNewestFirst) > 3)
        <button
          type="button"
          data-runs-toggle
          aria-expanded="false"
          data-label-show="Show all {{ count($stintsNewestFirst) }} runs"
          data-label-hide="Show fewer runs"
          class="ui-pressable inline-flex w-full items-center justify-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-xs font-semibold text-zinc-600 hover:border-zinc-300 hover:text-zinc-900"
        >
          <span data-runs-toggle-label>Show all {{ count($stintsNewestFirst) }} runs</span>
          <svg class="ui-chevron h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m6 9 6 6 6-6"/>
          </svg>
        </button>
      @endif
    </div>
  </div>
@endif
