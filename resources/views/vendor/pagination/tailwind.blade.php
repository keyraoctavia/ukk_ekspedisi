@if ($paginator->hasPages())
    @php
        $dasar  = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border px-3 text-sm';
        $biasa  = $dasar.' border-slate-300 bg-white text-slate-700 transition hover:border-brand-500 hover:bg-brand-50 hover:text-brand-700';
        $aktif  = $dasar.' border-brand-600 bg-brand-600 font-medium text-white';
        $mati   = $dasar.' cursor-not-allowed border-slate-200 bg-white text-slate-300';
    @endphp

    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-wrap items-center gap-1">
        {{-- Sebelumnya --}}
        @if ($paginator->onFirstPage())
            <span class="{{ $mati }}" aria-disabled="true" aria-label="Sebelumnya">&lsaquo;</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $biasa }}" aria-label="Sebelumnya">&lsaquo;</a>
        @endif

        {{-- Nomor halaman --}}
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="{{ $dasar }} border-transparent text-slate-400">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="{{ $aktif }}" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="{{ $biasa }}" aria-label="Ke halaman {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Berikutnya --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $biasa }}" aria-label="Berikutnya">&rsaquo;</a>
        @else
            <span class="{{ $mati }}" aria-disabled="true" aria-label="Berikutnya">&rsaquo;</span>
        @endif
    </nav>
@endif
