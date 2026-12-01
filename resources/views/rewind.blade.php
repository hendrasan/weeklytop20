@extends('layout')

@section('title', 'Your ' . $year . ' Rewind — Weekly Top 20')

@section('content')
  <section class="mx-auto max-w-5xl px-4 sm:px-6 py-8 sm:py-12">
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end justify-between gap-5">
      <div>
        <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700">
          <span>Yearly Rewind</span>
          <span>·</span>
          <span class="tabular-nums">{{ $year }}</span>
        </div>
        <h1 class="mt-2 font-display text-2xl sm:text-4xl font-extrabold tracking-tight text-zinc-900">
          Your {{ $year }} Rewind
        </h1>
        <p class="mt-1 text-sm text-zinc-500">
          The top 50 songs you enjoyed most throughout {{ $year }}.
        </p>
      </div>

      @if ($chart->isNotEmpty())
        <div class="flex items-center gap-2.5 shrink-0">
          <button
            type="button"
            data-rewind-create
            data-endpoint="{{ route('rewind.create-playlist', $year) }}"
            class="ui-pressable inline-flex items-center gap-2 rounded-full bg-brand-500 px-5 py-2.5 text-sm font-semibold text-zinc-950 shadow-sm hover:bg-brand-400"
          >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <line x1="12" y1="5" x2="12" y2="19"/>
              <line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            <span>Create Spotify Playlist</span>
          </button>

          <a
            href="#"
            target="_blank"
            rel="noopener noreferrer"
            data-rewind-open
            class="ui-pressable hidden inline-flex items-center gap-2 rounded-full bg-zinc-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-zinc-800"
          >
            <span>Play on Spotify</span>
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M7 17 17 7"/>
              <path d="M7 7h10v10"/>
            </svg>
          </a>
        </div>
      @endif
    </div>

    @if ($chart->isEmpty())
      <div class="ui-card p-12 text-center">
        <p class="text-sm font-medium text-zinc-900">No chart data for {{ $year }}</p>
        <p class="mt-1 text-sm text-zinc-500">Once you have weekly charts recorded in {{ $year }}, your Rewind will appear here.</p>
      </div>
    @else
      @php
        $buildSparkline = function (?array $runsRaw): ?string {
            if (empty($runsRaw) || count($runsRaw) < 2) {
                return null;
            }
            usort($runsRaw, fn ($a, $b) => ($a['period'] ?? 0) <=> ($b['period'] ?? 0));
            $count = count($runsRaw);
            $w = 60;
            $h = 20;
            $pts = [];
            foreach ($runsRaw as $i => $r) {
                $pos = max(1, min(20, (int) ($r['position'] ?? 20)));
                $x = round(($i / max(1, $count - 1)) * $w, 1);
                $y = round(2 + (($pos - 1) / 19) * ($h - 4), 1);
                $pts[] = "{$x},{$y}";
            }
            return implode(' ', $pts);
        };
      @endphp

      <div class="ui-card overflow-hidden">
        <div class="hidden md:grid grid-cols-12 items-center gap-4 border-b border-zinc-100 bg-zinc-50/80 px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-zinc-500">
          <div class="col-span-1 text-center">#</div>
          <div class="col-span-5">Track</div>
          <div class="col-span-2 text-center">Trend</div>
          <div class="col-span-1 text-center">Peak</div>
          <div class="col-span-1 text-center">Wks</div>
          <div class="col-span-2 text-right">History</div>
        </div>

        <div class="divide-y divide-zinc-100">
          @foreach ($chart as $index => $item)
            @php
              $position = $index + 1;
              $trackData = json_decode($item->track_data);
              $albumImage = $trackData->album->images[2]->url ?? ($trackData->album->images[1]->url ?? ($trackData->album->images[0]->url ?? null));
              $spotifyUrl = $trackData->external_urls->spotify ?? '#';
              $runsRaw = json_decode($item->chart_runs, true);
              $sparkPoints = $buildSparkline($runsRaw);
            @endphp

            <div class="ui-stagger-item">
              <div class="ui-row ui-cover-trigger grid grid-cols-12 items-center gap-3 sm:gap-4 px-4 sm:px-5 py-3.5">
                <div class="col-span-2 md:col-span-1 text-center">
                  <span class="font-display text-lg font-extrabold tabular-nums {{ $position <= 3 ? 'text-brand-600' : 'text-zinc-900' }}">
                    {{ $position }}
                  </span>
                </div>

                <div class="col-span-7 md:col-span-5 flex items-center gap-3.5 min-w-0">
                  <div class="ui-cover h-12 w-12 shrink-0 overflow-hidden rounded-lg bg-zinc-100 ring-1 ring-black/5">
                    @if ($albumImage)
                      <img
                        src="{{ $albumImage }}"
                        alt="{{ $item->track_name }}"
                        loading="lazy"
                        class="h-full w-full object-cover"
                      >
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
                      Peak #{{ $item->peak }}@if ($item->peak == 1) ({{ $item->weeks_on_no_1 }}w at #1)@endif · {{ $item->total_periods_on_chart }}w
                    </p>
                  </div>
                </div>

                {{-- Inline Year Sparkline --}}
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
                <div class="hidden md:flex md:col-span-1 flex-col items-center justify-center gap-0.5">
                  <span class="font-display text-sm font-bold tabular-nums {{ $item->peak == 1 ? 'text-brand-600' : 'text-zinc-800' }}">
                    #{{ $item->peak }}
                  </span>
                  @if ($item->peak == 1)
                    <span class="rounded-full bg-brand-50 px-1.5 py-0.5 text-[10px] font-semibold text-brand-700 tabular-nums whitespace-nowrap">
                      {{ $item->weeks_on_no_1 }}w
                    </span>
                  @endif
                </div>

                {{-- Weeks --}}
                <div class="hidden md:block md:col-span-1 text-center text-sm font-medium text-zinc-500 tabular-nums">
                  {{ $item->total_periods_on_chart }}w
                </div>

                {{-- History Expand + Play Actions --}}
                <div class="col-span-3 md:col-span-2 flex items-center justify-end gap-1.5 sm:gap-2">
                  @if (!empty($runsRaw))
                    <button
                      type="button"
                      data-history-toggle
                      aria-expanded="false"
                      aria-controls="history-panel-{{ $index }}"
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
                <div id="history-panel-{{ $index }}" class="ui-accordion" data-open="false">
                  <div class="ui-accordion-inner">
                    @include('_partials.chart-history', [
                      'runsRaw' => $runsRaw,
                      'currentPeriod' => null,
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
  </section>

  {{-- Confirmation Modal (replaces legacy SweetAlert2) --}}
  <div
    data-rewind-modal
    data-open="false"
    aria-hidden="true"
    role="dialog"
    aria-modal="true"
    aria-labelledby="rewind-modal-title"
    class="ui-modal-backdrop fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/40 backdrop-blur-[2px] p-4"
  >
    <div class="ui-modal-panel w-full max-w-md rounded-2xl bg-white p-6 shadow-modal">
      <div class="flex items-start gap-3.5">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
          <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2C6.477 2 2 6.477 2 12s4.477 10 10 10 10-4.477 10-10S17.523 2 12 2zm4.586 14.424a.622.622 0 0 1-.857.207c-2.348-1.435-5.304-1.76-8.785-.964a.623.623 0 0 1-.277-1.215c3.809-.87 7.076-.496 9.713 1.115a.624.624 0 0 1 .206.857zm1.224-2.723a.78.78 0 0 1-1.072.257c-2.687-1.652-6.785-2.131-9.965-1.166a.78.78 0 0 1-.452-1.493c3.632-1.102 8.147-.568 11.234 1.329a.78.78 0 0 1 .255 1.073zm.105-2.835C14.692 8.95 9.375 8.775 6.297 9.71a.935.935 0 1 1-.543-1.79c3.532-1.072 9.404-.865 13.115 1.338a.935.935 0 0 1-.954 1.608z"/>
          </svg>
        </div>
        <div>
          <h2 id="rewind-modal-title" class="font-display text-base font-bold text-zinc-900">
            Create your {{ $year }} Rewind playlist?
          </h2>
          <p class="mt-1 text-sm text-zinc-500 leading-relaxed">
            This will save a new playlist named <span class="font-medium text-zinc-700">"Your Top Songs in {{ $year }}"</span> directly to your Spotify library.
          </p>
        </div>
      </div>

      <p data-modal-error class="mt-4 hidden rounded-lg bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700"></p>

      <div class="mt-6 flex items-center justify-end gap-2.5">
        <button
          type="button"
          data-modal-cancel
          class="ui-pressable rounded-lg border border-zinc-200 bg-white px-4 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-50 disabled:opacity-50"
        >
          Cancel
        </button>
        <button
          type="button"
          data-modal-confirm
          class="ui-pressable inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-semibold text-zinc-950 hover:bg-brand-400 disabled:opacity-75"
        >
          <span data-btn-spinner class="hidden h-4 w-4 rounded-full border-2 border-zinc-950/25 border-t-zinc-950 ui-spinner" aria-hidden="true"></span>
          <span data-btn-label data-loading="false" class="ui-btn-label">Create Playlist</span>
        </button>
      </div>
    </div>
  </div>
@endsection
