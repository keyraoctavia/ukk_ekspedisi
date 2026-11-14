@props(['route', 'ikon'])
@if (Route::has($route))
<a href="{{ route($route) }}"
   class="flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs($route.'*') ? 'bg-brand-50 font-medium text-brand-700' : 'text-slate-600 hover:bg-slate-50' }}">
    <i data-lucide="{{ $ikon }}" class="size-4"></i>
    {{ $slot }}
</a>
@endif