<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>@yield('title', 'Weekly Top 20')</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

  @vite(['resources/css/app.css', 'resources/js/app.js'])

  @yield('styles')
</head>
<body class="bg-[#fafafa] text-zinc-900 antialiased flex flex-col min-h-screen selection:bg-brand-100 selection:text-brand-900">
  @include('_partials.header')

  <main class="flex-1">
    @yield('content')
  </main>

  <footer class="border-t border-zinc-200/70 bg-white/60 mt-16">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-zinc-500">
      <div class="flex items-center gap-2">
        <span class="inline-block h-2 w-2 rounded-full bg-brand-500"></span>
        <span class="font-medium text-zinc-700">Weekly Top 20</span>
        <span class="text-zinc-300">·</span>
        <span>Updated every Monday</span>
      </div>
      <p>Powered by Spotify listening history</p>
    </div>
  </footer>

  @yield('before_scripts')
  @yield('scripts')
</body>
</html>
