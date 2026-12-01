@extends('layout')

@section('title', 'Dashboard — Weekly Top 20')

@section('content')
  <section class="mx-auto max-w-6xl px-4 sm:px-6 py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
      <div class="lg:col-span-8">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">Your Latest Chart</p>
            <h1 class="mt-1 font-display text-2xl sm:text-3xl font-extrabold tracking-tight text-zinc-900">
              {{ $user->name }}'s Top 20
            </h1>
            <p class="mt-1 text-sm text-zinc-500 tabular-nums">
              Last updated {{ $chart->isNotEmpty() ? $chart[0]->created_at->format('d M Y, H:i') : 'N/A' }}
            </p>
          </div>

          @if ($chart->isNotEmpty() && !empty($user->spotify_id))
            <a
              href="{{ route('chart', $user->spotify_id) }}"
              class="ui-pressable inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-700 shadow-sm hover:border-zinc-300 hover:text-zinc-900"
            >
              <span>Public chart &amp; history</span>
              <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M7 17 17 7"/>
                <path d="M7 7h10v10"/>
              </svg>
            </a>
          @endif
        </div>

        @if ($chart->isEmpty())
          <div class="ui-card p-12 text-center">
            <p class="text-sm font-medium text-zinc-900">Your first chart is on the way</p>
            <p class="mt-1 text-sm text-zinc-500">Weekly charts are generated automatically every Monday.</p>
          </div>
        @else
          <div class="ui-card overflow-hidden divide-y divide-zinc-100">
            @foreach ($chart as $index => $item)
              @php
                $position = $index + 1;
                $trackData = json_decode($item->track_data);
                $albumImage = $trackData->album->images[2]->url ?? ($trackData->album->images[0]->url ?? null);
                $spotifyUrl = $trackData->external_urls->spotify ?? '#';
              @endphp

              <div class="ui-row ui-cover-trigger ui-stagger-item flex items-center gap-3.5 sm:gap-4 px-4 sm:px-5 py-3.5">
                <div class="flex w-11 shrink-0 flex-col items-center text-center">
                  <span class="font-display text-lg font-extrabold leading-none tabular-nums {{ $position === 1 ? 'text-brand-600' : 'text-zinc-900' }}">
                    {{ $position }}
                  </span>
                  <div class="mt-1 text-[11px] font-medium tabular-nums">
                    @if (empty($item->last_position))
                      <span class="text-sky-600 font-semibold">NEW</span>
                    @elseif ($position < $item->last_position)
                      <span class="inline-flex items-center gap-0.5 text-brand-600">
                        <svg class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <line x1="12" y1="19" x2="12" y2="5" />
                          <polyline points="5 12 12 5 19 12" />
                        </svg>
                        {{ $item->last_position }}
                      </span>
                    @elseif ($position > $item->last_position)
                      <span class="inline-flex items-center gap-0.5 text-rose-500">
                        <svg class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <line x1="12" y1="5" x2="12" y2="19" />
                          <polyline points="19 12 12 19 5 12" />
                        </svg>
                        {{ $item->last_position }}
                      </span>
                    @else
                      <span class="text-zinc-400">({{ $item->last_position }})</span>
                    @endif
                  </div>
                </div>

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
                </div>

                <a
                  href="{{ $spotifyUrl }}"
                  target="_blank"
                  rel="noopener noreferrer"
                  aria-label="Play {{ $item->track_name }} on Spotify"
                  class="ui-play-btn flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-zinc-200 bg-white text-zinc-700 hover:border-brand-500 hover:bg-brand-500 hover:text-zinc-950"
                >
                  <svg class="h-3.5 w-3.5 translate-x-[1px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <polygon points="6 4 20 12 6 20 6 4"/>
                  </svg>
                </a>
              </div>
            @endforeach
          </div>
        @endif
      </div>

      <div class="lg:col-span-4 lg:sticky lg:top-24">
        @include('_partials.sidebar')
      </div>
    </div>
  </section>
@endsection
