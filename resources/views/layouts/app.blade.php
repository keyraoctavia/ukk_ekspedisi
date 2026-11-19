<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Dashboard') — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
<div x-data="sidebar" class="flex min-h-screen">
    <div x-show="terbuka" x-cloak class="fixed inset-0 z-30 bg-black/40 lg:hidden" @click="terbuka=false"></div>
    <aside :class="terbuka ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 w-64 border-r bg-white transition-transform lg:static lg:translate-x-0">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-5 py-4">
            <img src="{{ asset('logo.svg') }}" alt="" class="size-9 shrink-0">
            <span class="text-base font-semibold leading-tight text-brand-700">Priangan Kilat Express</span>
        </a>
        @include('layouts.menu')
        <div class="px-5 py-3 text-xs text-slate-500">Peran: {{ ucfirst(auth()->user()->peran->value) }}</div>
    </aside>
    <div class="flex-1">
        <header class="flex items-center justify-between border-b bg-white px-6 py-3">
            <button class="lg:hidden" @click="terbuka=true"><i data-lucide="menu" class="size-5"></i></button>
            <h1 class="text-lg font-semibold">@yield('judul', 'Dashboard')</h1>

            <div x-data="dropdown" @click.outside="tutup" class="relative">
                <button @click="toggle" class="flex items-center gap-2 text-sm">
                    {{ auth()->user()->nama }} ({{ ucfirst(auth()->user()->peran->value) }})
                    <i data-lucide="chevron-down" class="size-4"></i>
                </button>
                <div x-show="buka" x-transition x-cloak class="absolute right-0 mt-2 w-44 rounded-lg border bg-white py-1 shadow-lg">
                    <a href="{{ route('password.edit') }}" class="block px-4 py-2 text-sm hover:bg-slate-50">Ganti Password</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="block w-full px-4 py-2 text-left text-sm hover:bg-slate-50">Logout</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="p-6">
            @if (session('sukses'))
              <div x-data="notifikasi(5)" x-show="tampil" x-transition class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('sukses') }}</div>
            @endif
            @if (session('galat'))
              <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('galat') }}</div>
            @endif

            @yield('konten')
        </main>
    </div>
</div>
</body>
</html>