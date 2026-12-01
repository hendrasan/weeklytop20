<aside class="space-y-4">
  <div class="ui-card p-5">
    <h2 class="font-display text-sm font-semibold text-zinc-900">Chart Preferences</h2>
    <p class="mt-1 text-xs text-zinc-500">Control how your weekly charts are generated and shared.</p>

    <div class="mt-5 space-y-4 divide-y divide-zinc-100">
      <div class="flex items-center justify-between gap-4">
        <label for="showPublicFeed" class="cursor-pointer">
          <span class="block text-sm font-medium text-zinc-900">Show in public feed</span>
          <span class="block text-xs text-zinc-500">Display your Top 20 on the homepage</span>
        </label>
        <div class="relative inline-flex items-center">
          <input id="showPublicFeed" type="checkbox" name="showPublicFeed" class="ui-switch-input sr-only" checked>
          <label for="showPublicFeed" class="ui-switch" aria-hidden="true">
            <span class="ui-switch-thumb"></span>
          </label>
        </div>
      </div>

      <div class="flex items-center justify-between gap-4 pt-4">
        <label for="stopFutureChart" class="cursor-pointer">
          <span class="block text-sm font-medium text-zinc-900">Generate future charts</span>
          <span class="block text-xs text-zinc-500">Automatically snapshot every Monday</span>
        </label>
        <div class="relative inline-flex items-center">
          <input id="stopFutureChart" type="checkbox" name="stopFutureChart" class="ui-switch-input sr-only" checked>
          <label for="stopFutureChart" class="ui-switch" aria-hidden="true">
            <span class="ui-switch-thumb"></span>
          </label>
        </div>
      </div>
    </div>
  </div>

  <div class="ui-card p-5 bg-zinc-900 text-white">
    <p class="text-xs font-medium uppercase tracking-wider text-brand-400">Yearly Rewind</p>
    <h3 class="mt-1 font-display text-base font-bold text-white">{{ now()->year }} Top 50</h3>
    <p class="mt-1 text-xs text-zinc-400 leading-relaxed">
      Explore your most played tracks of the year and save them straight to a Spotify playlist.
    </p>
    <a
      href="{{ route('rewind', now()->year) }}"
      class="ui-pressable mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-brand-500 px-3.5 py-2 text-sm font-semibold text-zinc-950 hover:bg-brand-400"
    >
      <span>Open {{ now()->year }} Rewind</span>
      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M5 12h14"/>
        <path d="m12 5 7 7-7 7"/>
      </svg>
    </a>
  </div>
</aside>
