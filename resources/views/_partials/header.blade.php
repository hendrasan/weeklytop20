<header class="sticky top-0 z-30 border-b border-zinc-200/75 bg-white/80 backdrop-blur-md">
  <div class="mx-auto max-w-6xl px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
    <a href="{{ route('home') }}" class="ui-pressable inline-flex items-center gap-2.5 group">
      <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-zinc-900 text-brand-400 shadow-sm">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M9 18V5l12-2v13"/>
          <circle cx="6" cy="18" r="3"/>
          <circle cx="18" cy="16" r="3"/>
        </svg>
      </span>
      <span class="font-display text-base font-bold tracking-tight text-zinc-900">
        Weekly Top 20
      </span>
    </a>

    <nav class="flex items-center gap-2 sm:gap-3" aria-label="Main navigation">
      @if (Auth::check())
        <a
          href="{{ route('dashboard') }}"
          class="ui-pressable rounded-lg px-3 py-1.5 text-sm font-medium {{ currentRouteName() === 'dashboard' ? 'bg-zinc-900 text-white' : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900' }}"
        >
          Dashboard
        </a>
        <a
          href="{{ route('rewind', now()->year) }}"
          class="ui-pressable hidden sm:inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium {{ currentRouteName() === 'rewind' ? 'bg-zinc-900 text-white' : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900' }}"
        >
          Rewind
        </a>
        <a
          href="{{ route('logout') }}"
          class="ui-pressable rounded-lg px-3 py-1.5 text-sm font-medium text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900"
        >
          Log out
        </a>
      @else
        <a
          href="{{ route('login.spotify') }}"
          class="ui-pressable inline-flex items-center gap-2 rounded-full bg-zinc-900 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-zinc-800"
        >
          <svg class="h-4 w-4 text-brand-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2C6.477 2 2 6.477 2 12s4.477 10 10 10 10-4.477 10-10S17.523 2 12 2zm4.586 14.424a.622.622 0 0 1-.857.207c-2.348-1.435-5.304-1.76-8.785-.964a.623.623 0 0 1-.277-1.215c3.809-.87 7.076-.496 9.713 1.115a.624.624 0 0 1 .206.857zm1.224-2.723a.78.78 0 0 1-1.072.257c-2.687-1.652-6.785-2.131-9.965-1.166a.78.78 0 0 1-.452-1.493c3.632-1.102 8.147-.568 11.234 1.329a.78.78 0 0 1 .255 1.073zm.105-2.835C14.692 8.95 9.375 8.775 6.297 9.71a.935.935 0 1 1-.543-1.79c3.532-1.072 9.404-.865 13.115 1.338a.935.935 0 0 1-.954 1.608z"/>
          </svg>
          <span>Connect Spotify</span>
        </a>
      @endif
    </nav>
  </div>
</header>
