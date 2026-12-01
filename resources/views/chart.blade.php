@extends('layout')

@section('title', $user->name . "'s Top 20 — Weekly Top 20")

@section('content')
  <section class="mx-auto max-w-5xl px-4 sm:px-6 py-8 sm:py-12">
    @php
      $periodsCollection = isset($available_periods) ? $available_periods : collect();
      $periodsByYear = [];
      $activeYear = null;

      foreach ($periodsCollection as $p) {
          try {
              $dt = \Carbon\Carbon::parse($p->chart_date);
              $yr = $dt->format('Y');
              $dateFormatted = $dt->format('d M Y');
          } catch (\Throwable $e) {
              $yr = 'Archive';
              $dateFormatted = null;
          }

          if ((int) $p->period === (int) $current_period) {
              $activeYear = $yr;
          }

          $periodsByYear[$yr][] = [
              'period' => (int) $p->period,
              'date' => $dateFormatted,
          ];
      }

      if ($activeYear === null && !empty($periodsByYear)) {
          $activeYear = array_key_first($periodsByYear);
      }

      $currentDateLabel = $chart->isNotEmpty() ? $chart[0]->created_at->format('d M Y') : null;
    @endphp

    {{-- Page Header --}}
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end justify-between gap-5">
      <div>
        <a href="{{ route('home') }}" class="ui-pressable inline-flex items-center gap-1.5 text-xs font-medium text-zinc-500 hover:text-zinc-900">
          <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m15 18-6-6 6-6"/>
          </svg>
          <span>All charts</span>
        </a>
        <h1 class="mt-2 font-display text-2xl sm:text-3xl font-extrabold tracking-tight text-zinc-900">
          {{ $user->name }}'s Top 20
        </h1>
        <p class="mt-1 text-sm text-zinc-500 tabular-nums">
          @if ($currentDateLabel)
            <span>{{ $currentDateLabel }}</span>
            <span class="mx-1.5 text-zinc-300">·</span>
          @endif
          <span>Week {{ $current_period }} of {{ $latest_period }}</span>
        </p>
      </div>

      {{-- Unified Segmented Week Navigator + Origin-Aware Picker --}}
      <div class="flex flex-wrap items-center gap-2">
        <div class="relative" data-week-picker>
          <div class="inline-flex items-center rounded-xl bg-white p-1 shadow-sm ring-1 ring-black/[0.08]">
            @if ($current_period > 1)
              <a
                href="{{ route('chart', [$user->spotify_id, $current_period - 1]) }}"
                aria-label="Previous week"
                title="Previous week (Week {{ $current_period - 1 }})"
                class="ui-pressable flex h-8 w-8 items-center justify-center rounded-lg text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900"
              >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="m15 18-6-6 6-6"/>
                </svg>
              </a>
            @else
              <span
                aria-disabled="true"
                class="flex h-8 w-8 items-center justify-center rounded-lg text-zinc-300 cursor-not-allowed"
              >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="m15 18-6-6 6-6"/>
                </svg>
              </span>
            @endif

            <button
              type="button"
              data-week-picker-trigger
              aria-expanded="false"
              aria-haspopup="true"
              class="ui-pressable mx-0.5 inline-flex h-8 items-center gap-2 rounded-lg px-3 text-xs font-semibold text-zinc-800 hover:bg-zinc-100 tabular-nums"
            >
              <svg class="h-3.5 w-3.5 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                <line x1="16" y1="2" x2="16" y2="6"/>
                <line x1="8" y1="2" x2="8" y2="6"/>
                <line x1="3" y1="10" x2="21" y2="10"/>
              </svg>
              <span>{{ $currentDateLabel ?? ('Week #' . $current_period) }}</span>
              <span class="text-zinc-400 font-medium">Wk {{ $current_period }}</span>
              <svg class="ui-chevron h-3.5 w-3.5 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m6 9 6 6 6-6"/>
              </svg>
            </button>

            @if ($current_period < $latest_period)
              <a
                href="{{ route('chart', [$user->spotify_id, $current_period + 1]) }}"
                aria-label="Next week"
                title="Next week (Week {{ $current_period + 1 }})"
                class="ui-pressable flex h-8 w-8 items-center justify-center rounded-lg text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900"
              >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="m9 18 6-6-6-6"/>
                </svg>
              </a>
            @else
              <span
                aria-disabled="true"
                class="flex h-8 w-8 items-center justify-center rounded-lg text-zinc-300 cursor-not-allowed"
              >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="m9 18 6-6-6-6"/>
                </svg>
              </span>
            @endif
          </div>

          {{-- Week Picker Popover --}}
          @if (!empty($periodsByYear))
            <div
              data-week-picker-popover
              data-open="false"
              aria-hidden="true"
              class="ui-popover absolute left-0 sm:left-auto sm:right-0 mt-2 z-40 w-72 rounded-2xl bg-white p-3 shadow-modal"
            >
              <div class="flex items-center justify-between px-1 pb-2.5">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Jump to week</span>
                <span class="text-[11px] text-zinc-400 tabular-nums">{{ $latest_period }} total</span>
              </div>

              {{-- Year filter tabs --}}
              @if (count($periodsByYear) > 1)
                <div class="flex items-center gap-1 overflow-x-auto pb-2.5 mb-2 border-b border-zinc-100" role="tablist" aria-label="Filter by year">
                  @foreach (array_keys($periodsByYear) as $yr)
                    <button
                      type="button"
                      role="tab"
                      data-year-tab="{{ $yr }}"
                      aria-selected="{{ $yr === $activeYear ? 'true' : 'false' }}"
                      class="ui-pressable shrink-0 rounded-lg px-2.5 py-1 text-xs font-semibold tabular-nums {{ $yr === $activeYear ? 'bg-zinc-900 text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200/80' }}"
                    >
                      {{ $yr }}
                    </button>
                  @endforeach
                </div>
              @endif

              {{-- Weeks list per year --}}
              <div class="max-h-64 overflow-y-auto pr-0.5 space-y-0.5">
                @foreach ($periodsByYear as $yr => $items)
                  <div data-year-panel="{{ $yr }}" class="{{ $yr === $activeYear ? '' : 'hidden' }} space-y-0.5">
                    @foreach ($items as $pItem)
                      @php $isCurr = $pItem['period'] === (int) $current_period; @endphp
                      <a
                        href="{{ route('chart', [$user->spotify_id, $pItem['period']]) }}"
                        data-current-week="{{ $isCurr ? 'true' : 'false' }}"
                        class="flex items-center justify-between rounded-lg px-2.5 py-2 text-xs transition-colors duration-150 tabular-nums
                          {{ $isCurr
                            ? 'bg-brand-50 font-semibold text-brand-800'
                            : 'text-zinc-700 hover:bg-zinc-100 hover:text-zinc-900' }}"
                      >
                        <span class="flex items-center gap-2">
                          <span class="h-1.5 w-1.5 rounded-full {{ $isCurr ? 'bg-brand-500' : 'bg-transparent' }}"></span>
                          <span>{{ $pItem['date'] ?? ('Week #' . $pItem['period']) }}</span>
                        </span>
                        <span class="{{ $isCurr ? 'text-brand-700' : 'text-zinc-400' }}">Wk {{ $pItem['period'] }}</span>
                      </a>
                    @endforeach
                  </div>
                @endforeach
              </div>
            </div>
          @endif
        </div>

        @if ($current_period < $latest_period)
          <a
            href="{{ route('chart', $user->spotify_id) }}"
            class="ui-pressable inline-flex h-10 items-center gap-1.5 rounded-xl bg-zinc-900 px-3.5 text-xs font-semibold text-white shadow-sm hover:bg-zinc-800"
          >
            <span>Latest</span>
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M5 12h14"/>
              <path d="m12 5 7 7-7 7"/>
            </svg>
          </a>
        @endif
      </div>
    </div>

    @if ($chart->isEmpty())
      <div class="ui-card p-12 text-center">
        <p class="text-sm font-medium text-zinc-900">No tracks found for this week.</p>
      </div>
    @else
      @php
        $topTrack = $chart->first();
        $remainingTracks = $chart->slice(1)->values();

        $buildSparkline = function (?array $runsRaw): ?string {
            if (empty($runsRaw) || count($runsRaw) < 2) {
                return null;
            }
            usort($runsRaw, fn ($a, $b) => ($a['period'] ?? 0) <=> ($b['period'] ?? 0));
            $recent = array_slice($runsRaw, -10);
            $count = count($recent);
            $w = 60;
            $h = 20;
            $pts = [];
            foreach ($recent as $i => $r) {
                $pos = max(1, min(20, (int) ($r['position'] ?? 20)));
                $x = round(($i / max(1, $count - 1)) * $w, 1);
                $y = round(2 + (($pos - 1) / 19) * ($h - 4), 1);
                $pts[] = "{$x},{$y}";
            }
            return implode(' ', $pts);
        };
      @endphp

      {{-- #1 Spotlight Hero --}}
      @php
        $topData = json_decode($topTrack->track_data);
        $topImage = $topData->album->images[1]->url ?? ($topData->album->images[0]->url ?? null);
        $topUrl = $topData->external_urls->spotify ?? '#';
        $topRuns = json_decode($topTrack->chart_runs, true);
        $topIsReentry = empty($topTrack->last_position) && ($topTrack->is_reentry || $topTrack->periods_on_chart > 1);
        $topIsNew = empty($topTrack->last_position) && !$topIsReentry;
      @endphp

      <article class="ui-card ui-cover-trigger ui-stagger-item overflow-hidden mb-6 ring-1 ring-brand-500/20">
        <div class="p-5 sm:p-6">
          <div class="flex flex-col sm:flex-row sm:items-center gap-5">
            <div class="flex items-center gap-4 shrink-0">
              <div class="flex flex-col items-center justify-center w-12">
                <span class="font-display text-4xl sm:text-5xl font-extrabold leading-none text-brand-600 tabular-nums">1</span>
                <div class="mt-2">
                  @if ($topIsNew)
                    <span class="rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-sky-700">New</span>
                  @elseif ($topIsReentry)
                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-amber-700">RE</span>
                  @elseif ($topTrack->last_position > 1)
                    <span class="inline-flex items-center gap-0.5 text-xs font-semibold text-brand-600 tabular-nums">
                      <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="12" y1="19" x2="12" y2="5" />
                        <polyline points="5 12 12 5 19 12" />
                      </svg>
                      {{ $topTrack->last_position - 1 }}
                    </span>
                  @else
                    <span class="text-xs font-medium text-zinc-400">—</span>
                  @endif
                </div>
              </div>

              <div class="ui-cover h-24 w-24 sm:h-28 sm:w-28 shrink-0 overflow-hidden rounded-2xl bg-zinc-100 ring-1 ring-black/5 shadow-sm">
                @if ($topImage)
                  <img src="{{ $topImage }}" alt="{{ $topTrack->track_name }}" class="h-full w-full object-cover">
                @endif
              </div>
            </div>

            <div class="min-w-0 flex-1">
              <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span>
                <span>This Week's #1</span>
              </div>

              <h2 class="mt-2 font-display text-xl sm:text-2xl font-extrabold tracking-tight text-zinc-900 leading-snug">
                <a href="{{ $topUrl }}" target="_blank" rel="noopener noreferrer" class="hover:text-brand-600 transition-colors duration-150">
                  {{ $topTrack->track_name }}
                </a>
              </h2>
              <p class="mt-0.5 text-sm sm:text-base text-zinc-500">{{ $topTrack->track_artist }}</p>

              <div class="mt-3.5 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-zinc-500 tabular-nums">
                <span>
                  <strong class="font-semibold text-zinc-800">{{ $topTrack->periods_on_chart }}</strong>
                  {{ $topTrack->periods_on_chart > 1 ? 'weeks' : 'week' }} on chart
                </span>
                @if (!empty($topTrack->last_position))
                  <span class="text-zinc-300">·</span>
                  <span>Last week <strong class="font-semibold text-zinc-800">#{{ $topTrack->last_position }}</strong></span>
                @endif
              </div>
            </div>

            <div class="flex sm:flex-col items-center sm:items-end justify-between sm:justify-center gap-2.5 shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-zinc-100">
              <a
                href="{{ $topUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="ui-pressable inline-flex items-center gap-2 rounded-full bg-brand-500 px-4 py-2 text-xs font-semibold text-zinc-950 shadow-sm hover:bg-brand-400"
              >
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                  <polygon points="6 4 20 12 6 20 6 4"/>
                </svg>
                <span>Play on Spotify</span>
              </a>

              @if (!empty($topRuns))
                <button
                  type="button"
                  data-history-toggle
                  aria-expanded="false"
                  aria-controls="history-panel-0"
                  class="ui-pressable inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs font-medium text-zinc-600 hover:border-zinc-300 hover:text-zinc-900"
                >
                  <span>Chart history</span>
                  <svg class="ui-chevron h-3.5 w-3.5 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m6 9 6 6 6-6"/>
                  </svg>
                </button>
              @endif
            </div>
          </div>
        </div>

        @if (!empty($topRuns))
          <div id="history-panel-0" class="ui-accordion" data-open="false">
            <div class="ui-accordion-inner">
              @include('_partials.chart-history', [
                'runsRaw' => $topRuns,
                'currentPeriod' => $current_period,
                'user' => $user,
              ])
            </div>
          </div>
        @endif
      </article>

      {{-- #2 to #20 Compact Scannable List --}}
      @if ($remainingTracks->isNotEmpty())
        <div class="ui-card overflow-hidden">
          <div class="hidden md:grid grid-cols-12 items-center gap-4 border-b border-zinc-100 bg-zinc-50/80 px-5 py-2.5 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
            <div class="col-span-1 text-center">#</div>
            <div class="col-span-5">Track</div>
            <div class="col-span-2 text-center">Recent</div>
            <div class="col-span-1 text-center">Peak</div>
            <div class="col-span-1 text-center">Wks</div>
            <div class="col-span-2 text-right">History</div>
          </div>

          <div class="divide-y divide-zinc-100">
            @foreach ($remainingTracks as $idx => $item)
              @php
                $position = $idx + 2;
                $panelIndex = $idx + 1;
                $trackData = json_decode($item->track_data);
                $albumImage = $trackData->album->images[2]->url ?? ($trackData->album->images[1]->url ?? ($trackData->album->images[0]->url ?? null));
                $spotifyUrl = $trackData->external_urls->spotify ?? '#';
                $runsRaw = json_decode($item->chart_runs, true);
                $sparkPoints = $buildSparkline($runsRaw);
                $isReentry = empty($item->last_position) && ($item->is_reentry || $item->periods_on_chart > 1);
                $isNew = empty($item->last_position) && !$isReentry;
              @endphp

              <div class="ui-stagger-item">
                <div class="ui-row ui-cover-trigger grid grid-cols-12 items-center gap-3 sm:gap-4 px-4 sm:px-5 py-3.5">
                  {{-- Position & Delta --}}
                  <div class="col-span-2 md:col-span-1 flex flex-col items-center text-center">
                    <span class="font-display text-lg sm:text-xl font-extrabold leading-none text-zinc-900 tabular-nums">
                      {{ $position }}
                    </span>
                    <div class="mt-1">
                      @if ($isNew)
                        <span class="rounded bg-sky-50 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-sky-700">New</span>
                      @elseif ($isReentry)
                        <span class="rounded bg-amber-50 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-amber-700" title="Re-entry">RE</span>
                      @elseif ($position < $item->last_position)
                        <span class="inline-flex items-center gap-0.5 text-[11px] font-semibold text-brand-600 tabular-nums">
                          <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="19" x2="12" y2="5" />
                            <polyline points="5 12 12 5 19 12" />
                          </svg>
                          {{ abs($position - $item->last_position) }}
                        </span>
                      @elseif ($position > $item->last_position)
                        <span class="inline-flex items-center gap-0.5 text-[11px] font-semibold text-rose-500 tabular-nums">
                          <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19" />
                            <polyline points="19 12 12 19 5 12" />
                          </svg>
                          {{ abs($position - $item->last_position) }}
                        </span>
                      @else
                        <span class="text-[11px] text-zinc-300">—</span>
                      @endif
                    </div>
                  </div>

                  {{-- Cover + Track Info --}}
                  <div class="col-span-7 md:col-span-5 flex items-center gap-3.5 min-w-0">
                    <div class="ui-cover h-12 w-12 shrink-0 overflow-hidden rounded-lg bg-zinc-100 ring-1 ring-black/5">
                      @if ($albumImage)
                        <img src="{{ $albumImage }}" alt="{{ $item->track_name }}" loading="lazy" class="h-full w-full object-cover">
                      @endif
                    </div>
                    <div class="min-w-0 flex-1">
                      <a
                        href="{{ $spotifyUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="block truncate text-sm sm:text-base font-semibold text-zinc-900 hover:text-brand-600 transition-colors duration-150"
                      >
                        {{ $item->track_name }}
                      </a>
                      <p class="truncate text-xs sm:text-sm text-zinc-500">{{ $item->track_artist }}</p>
                      <p class="mt-0.5 text-[11px] text-zinc-400 tabular-nums md:hidden">
                        Peak #{{ $item->peak_position }} · {{ $item->periods_on_chart }}w
                      </p>
                    </div>
                  </div>

                  {{-- Inline Recent Sparkline --}}
                  <div class="hidden md:flex md:col-span-2 items-center justify-center">
                    @if ($sparkPoints)
                      <svg viewBox="0 0 60 20" class="h-5 w-16 overflow-visible" aria-hidden="true">
                        <polyline
                          points="{{ $sparkPoints }}"
                          fill="none"
                          stroke="#a1a1aa"
                          stroke-width="1.5"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                        />
                      </svg>
                    @else
                      <span class="text-xs text-zinc-300">—</span>
                    @endif
                  </div>

                  {{-- Peak --}}
                  <div class="hidden md:block md:col-span-1 text-center text-sm font-semibold tabular-nums {{ $item->peak_position == 1 ? 'text-rose-500' : 'text-zinc-700' }}">
                    #{{ $item->peak_position }}
                  </div>

                  {{-- Weeks on chart --}}
                  <div class="hidden md:block md:col-span-1 text-center text-sm font-medium text-zinc-500 tabular-nums">
                    {{ $item->periods_on_chart }}w
                  </div>

                  {{-- History Expand + Play Actions --}}
                  <div class="col-span-3 md:col-span-2 flex items-center justify-end gap-1.5 sm:gap-2">
                    @if (!empty($runsRaw))
                      <button
                        type="button"
                        data-history-toggle
                        aria-expanded="false"
                        aria-controls="history-panel-{{ $panelIndex }}"
                        aria-label="Toggle chart history for {{ $item->track_name }}"
                        class="ui-pressable inline-flex items-center gap-1 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs font-medium text-zinc-600 hover:border-zinc-300 hover:text-zinc-900"
                      >
                        <span class="hidden sm:inline">History</span>
                        <svg class="ui-chevron h-3.5 w-3.5 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <path d="m6 9 6 6 6-6"/>
                        </svg>
                      </button>
                    @endif

                    <a
                      href="{{ $spotifyUrl }}"
                      target="_blank"
                      rel="noopener noreferrer"
                      aria-label="Play {{ $item->track_name }} on Spotify"
                      class="ui-play-btn flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-zinc-200 bg-white text-zinc-700 hover:border-brand-500 hover:bg-brand-500 hover:text-zinc-950"
                    >
                      <svg class="h-3 w-3 translate-x-[0.5px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <polygon points="6 4 20 12 6 20 6 4"/>
                      </svg>
                    </a>
                  </div>
                </div>

                @if (!empty($runsRaw))
                  <div id="history-panel-{{ $panelIndex }}" class="ui-accordion" data-open="false">
                    <div class="ui-accordion-inner">
                      @include('_partials.chart-history', [
                        'runsRaw' => $runsRaw,
                        'currentPeriod' => $current_period,
                        'user' => $user,
                      ])
                    </div>
                  </div>
                @endif
              </div>
            @endforeach
          </div>
        </div>
      @endif
    @endif
  </section>
@endsection
