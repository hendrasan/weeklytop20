@extends('layout')

@section('content')
  <section class="border-b border-zinc-200/70 bg-white">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 py-12 sm:py-16 text-center">
      <div class="inline-flex items-center gap-2 rounded-full border border-zinc-200 bg-zinc-50 px-3 py-1 text-xs font-medium text-zinc-600">
        <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span>
        <span>Fresh charts every Monday</span>
      </div>

      <h1 class="mt-4 font-display text-3xl sm:text-5xl font-extrabold tracking-tight text-zinc-900">
        Your personal weekly music chart.
      </h1>

      <p class="mx-auto mt-3 max-w-xl text-base sm:text-lg text-zinc-500 leading-relaxed">
        Track your top 20 Spotify songs week by week, follow peak positions and chart runs, and turn your year into a Rewind playlist.
      </p>

      <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
        @if (!Auth::check())
          <a
            href="{{ route('login.spotify') }}"
            class="ui-pressable inline-flex items-center gap-2.5 rounded-full bg-brand-500 px-6 py-3 text-sm font-semibold text-zinc-950 shadow-sm hover:bg-brand-400"
          >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
              <path d="M12 2C6.477 2 2 6.477 2 12s4.477 10 10 10 10-4.477 10-10S17.523 2 12 2zm4.586 14.424a.622.622 0 0 1-.857.207c-2.348-1.435-5.304-1.76-8.785-.964a.623.623 0 0 1-.277-1.215c3.809-.87 7.076-.496 9.713 1.115a.624.624 0 0 1 .206.857zm1.224-2.723a.78.78 0 0 1-1.072.257c-2.687-1.652-6.785-2.131-9.965-1.166a.78.78 0 0 1-.452-1.493c3.632-1.102 8.147-.568 11.234 1.329a.78.78 0 0 1 .255 1.073zm.105-2.835C14.692 8.95 9.375 8.775 6.297 9.71a.935.935 0 1 1-.543-1.79c3.532-1.072 9.404-.865 13.115 1.338a.935.935 0 0 1-.954 1.608z"/>
            </svg>
            <span>Login with Spotify</span>
          </a>
        @else
          <a
            href="{{ route('dashboard') }}"
            class="ui-pressable inline-flex items-center gap-2 rounded-full bg-zinc-900 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-zinc-800"
          >
            <span>Go to Your Dashboard</span>
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M5 12h14"/>
              <path d="m12 5 7 7-7 7"/>
            </svg>
          </a>
        @endif
      </div>
    </div>
  </section>

  <section class="mx-auto max-w-6xl px-4 sm:px-6 py-10 sm:py-12">
    <div class="mb-6 flex items-baseline justify-between gap-4">
      <div>
        <h2 class="font-display text-lg font-bold tracking-tight text-zinc-900">Community Charts</h2>
        <p class="text-sm text-zinc-500">See what listeners are spinning this week.</p>
      </div>
    </div>

    @if ($users->isEmpty())
      <div class="ui-card p-12 text-center">
        <p class="text-sm font-medium text-zinc-900">No public charts yet</p>
        <p class="mt-1 text-sm text-zinc-500">Connect your Spotify account to generate the first weekly Top 20.</p>
      </div>
    @else
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach ($users as $user)
          @php
            $topTracks = $user->latest_chart_top_tracks;
            $firstTrack = $topTracks->first();
            $firstTrackData = $firstTrack ? json_decode($firstTrack->track_data) : null;
            $heroImage = $firstTrackData->album->images[1]->url ?? ($firstTrackData->album->images[0]->url ?? null);
            $latestPeriod = $user->latest_chart->period ?? ($firstTrack->period ?? null);
          @endphp

          <article class="ui-card ui-card-interactive ui-cover-trigger ui-stagger-item flex flex-col overflow-hidden group">
            {{-- Atmospheric #1 Album Art Header --}}
            <a href="{{ route('chart', $user->spotify_id) }}" class="relative block overflow-hidden bg-zinc-950 px-5 py-5 text-white">
              @if ($heroImage)
                <img
                  src="{{ $heroImage }}"
                  alt=""
                  aria-hidden="true"
                  class="pointer-events-none absolute inset-0 h-full w-full object-cover scale-110 blur-xl opacity-45"
                >
                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-zinc-950/90 via-zinc-950/55 to-zinc-950/35"></div>
              @endif

              <div class="relative flex items-center gap-3.5">
                <div class="ui-cover h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-white/10 ring-1 ring-white/20 shadow-md">
                  @if ($heroImage)
                    <img src="{{ $heroImage }}" alt="{{ $firstTrack->track_name ?? $user->name }}" loading="lazy" class="h-full w-full object-cover">
                  @else
                    <div class="flex h-full w-full items-center justify-center text-brand-400">
                      <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 18V5l12-2v13"/>
                        <circle cx="6" cy="18" r="3"/>
                        <circle cx="18" cy="16" r="3"/>
                      </svg>
                    </div>
                  @endif
                </div>

                <div class="min-w-0 flex-1">
                  <div class="flex items-center justify-between gap-2">
                    <h3 class="font-display text-base font-bold tracking-tight text-white truncate">
                      {{ $user->name }}
                    </h3>
                    @if ($latestPeriod)
                      <span class="shrink-0 rounded-full bg-white/15 backdrop-blur-sm px-2 py-0.5 text-[10px] font-semibold text-zinc-100 tabular-nums">
                        Wk {{ $latestPeriod }}
                      </span>
                    @endif
                  </div>
                  <p class="mt-0.5 text-xs text-zinc-300 tabular-nums">
                    {{ $user->latest_chart->created_at->format('d M Y') }}
                  </p>
                </div>
              </div>
            </a>

            {{-- Top 3 Tracks --}}
            <div class="flex-1 divide-y divide-zinc-100 px-5 py-1.5">
              @foreach ($topTracks as $c)
                @php
                  $cData = json_decode($c->track_data);
                  $cImage = $cData->album->images[2]->url ?? ($cData->album->images[1]->url ?? ($cData->album->images[0]->url ?? null));
                  $isReentry = empty($c->last_position) && ($c->is_reentry || ($c->periods_on_chart ?? 1) > 1);
                  $isNew = empty($c->last_position) && !$isReentry;
                @endphp

                <div class="flex items-center gap-3 py-3">
                  <div class="flex w-7 shrink-0 flex-col items-center">
                    <span class="font-display text-base font-extrabold leading-none tabular-nums {{ $c->position === 1 ? 'text-brand-600' : 'text-zinc-900' }}">
                      {{ $c->position }}
                    </span>
                    <div class="mt-1 h-3 flex items-center justify-center">
                      @if ($isNew)
                        <span class="text-[9px] font-bold uppercase tracking-wider text-sky-600">New</span>
                      @elseif ($isReentry)
                        <span class="text-[9px] font-bold uppercase tracking-wider text-amber-600">RE</span>
                      @elseif ($c->position < $c->last_position)
                        <svg class="h-3 w-3 text-brand-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-label="Up">
                          <line x1="12" y1="19" x2="12" y2="5" />
                          <polyline points="5 12 12 5 19 12" />
                        </svg>
                      @elseif ($c->position > $c->last_position)
                        <svg class="h-3 w-3 text-rose-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-label="Down">
                          <line x1="12" y1="5" x2="12" y2="19" />
                          <polyline points="19 12 12 19 5 12" />
                        </svg>
                      @else
                        <span class="h-0.5 w-2 rounded-full bg-zinc-300" aria-label="No change"></span>
                      @endif
                    </div>
                  </div>

                  <div class="h-10 w-10 shrink-0 overflow-hidden rounded-lg bg-zinc-100 ring-1 ring-black/5">
                    @if ($cImage)
                      <img src="{{ $cImage }}" alt="{{ $c->track_name }}" loading="lazy" class="h-full w-full object-cover">
                    @endif
                  </div>

                  <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-zinc-900 leading-snug">{{ $c->track_name }}</p>
                    <p class="truncate text-xs text-zinc-500 mt-0.5">{{ $c->track_artist }}</p>
                  </div>

                  @if (!empty($c->periods_on_chart))
                    <span class="shrink-0 text-[11px] font-medium text-zinc-400 tabular-nums">
                      {{ $c->periods_on_chart }}w
                    </span>
                  @endif
                </div>
              @endforeach
            </div>

            {{-- Footer CTA --}}
            <div class="border-t border-zinc-100 bg-zinc-50/60 px-5 py-3">
              <a
                href="{{ route('chart', $user->spotify_id) }}"
                class="ui-pressable flex w-full items-center justify-between text-xs font-semibold text-zinc-700 hover:text-zinc-950"
              >
                <span>View full Top 20</span>
                <svg class="ui-card-arrow h-4 w-4 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M5 12h14"/>
                  <path d="m12 5 7 7-7 7"/>
                </svg>
              </a>
            </div>
          </article>
        @endforeach
      </div>

      <div class="mt-8">
        {{ $users->links() }}
      </div>
    @endif
  </section>
@endsection
