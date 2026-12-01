@extends('mobile.layout')

@section('title', 'Tarifeler')

@php
    $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    // Aktif filtre var mı (sıralama hariç)?
    $hasFilter = request()->hasAny(['operator', 'type', 'has_5g', 'no_commitment']);
@endphp

@section('content')
<div class="flex flex-col min-h-screen">

    <header class="safe-t px-5 pb-2 flex items-center justify-between">
        <span class="logo"><span class="mark">≈</span><span class="grad-text">tarife</span></span>
        @if($hasFilter)
            <a href="{{ route('mobile.tariffs') }}" class="pill">✕ Filtreyi temizle</a>
        @endif
    </header>

    {{-- Süzme + sıralama (chip'ler, değişince otomatik gönderilir) --}}
    <form method="GET" action="{{ route('mobile.tariffs') }}" id="filterForm">
        {{-- sıralama formla taşınsın --}}
        <input type="hidden" name="sort" id="sortInput" value="{{ request('sort') }}">

        <div class="px-5 pt-1 pb-2 flex gap-2 overflow-x-auto no-scrollbar">
            @php($op = request('operator'))
            <label class="chipf">
                <input type="radio" name="operator" value="" class="peer sr-only" @checked(!$op) onchange="filterForm.submit()">
                <span>Tüm operatörler</span>
            </label>
            @foreach($operators as $operator)
                <label class="chipf">
                    <input type="radio" name="operator" value="{{ $operator->slug }}" class="peer sr-only" @checked($op === $operator->slug) onchange="filterForm.submit()">
                    <span>{{ $operator->name }}</span>
                </label>
            @endforeach
        </div>

        <div class="px-5 pb-3 flex gap-2 overflow-x-auto no-scrollbar">
            @php($type = request('type'))
            <label class="chipf">
                <input type="radio" name="type" value="" class="peer sr-only" @checked(!$type) onchange="filterForm.submit()">
                <span>Tümü</span>
            </label>
            <label class="chipf">
                <input type="radio" name="type" value="faturali" class="peer sr-only" @checked($type === 'faturali') onchange="filterForm.submit()">
                <span>Faturalı</span>
            </label>
            <label class="chipf">
                <input type="radio" name="type" value="faturasiz" class="peer sr-only" @checked($type === 'faturasiz') onchange="filterForm.submit()">
                <span>Faturasız</span>
            </label>
            <label class="chipf">
                <input type="checkbox" name="has_5g" value="1" class="peer sr-only" @checked(request()->boolean('has_5g')) onchange="filterForm.submit()">
                <span>5G</span>
            </label>
            <label class="chipf">
                <input type="checkbox" name="no_commitment" value="1" class="peer sr-only" @checked(request()->boolean('no_commitment')) onchange="filterForm.submit()">
                <span>Taahhütsüz</span>
            </label>
        </div>
    </form>

    {{-- Sıralama satırı --}}
    <div class="px-5 pb-3 flex items-center gap-2 overflow-x-auto no-scrollbar text-sm">
        <span class="text-[var(--muted)] shrink-0">Sırala:</span>
        @php($sort = request('sort'))
        @foreach(['' => 'En ucuz', 'gb_desc' => 'En çok internet', 'per_gb_asc' => 'GB başına ucuz'] as $val => $lbl)
            <button type="button" onclick="setSort('{{ $val }}')"
                    class="shrink-0 px-3 py-1.5 rounded-full font-semibold border transition"
                    style="{{ ($sort ?? '') === $val ? 'background:var(--brand);color:#fff;border-color:transparent;' : 'background:#fff;color:var(--muted);border-color:var(--line);' }}">
                {{ $lbl }}
            </button>
        @endforeach
    </div>

    <main class="flex-1 px-5 pb-28">
        <p class="text-sm text-[var(--muted)] mb-3">{{ $tariffs->total() }} tarife</p>

        @if($tariffs->total() === 0)
            <div class="text-center py-16 pop">
                <div class="text-5xl mb-4">🔍</div>
                <h2 class="text-lg font-extrabold mb-2">Bu filtrelere uygun tarife yok</h2>
                <a href="{{ route('mobile.tariffs') }}" class="grad-text font-semibold">Filtreyi temizle</a>
            </div>
        @else
            <div id="tariffList">
                @include('mobile.partials.tariff-items', ['tariffs' => $tariffs, 'favIds' => $favIds])
            </div>

            {{-- Sonsuz kaydırma tetikleyicisi --}}
            <div id="loadMore" class="py-6 text-center text-sm text-[var(--muted)] hidden"
                 data-has-more="{{ $tariffs->hasMorePages() ? '1' : '0' }}"
                 data-next-page="{{ $tariffs->currentPage() + 1 }}">
                <span class="inline-block w-5 h-5 rounded-full border-2 border-[var(--line)] border-t-[var(--brand)] animate-spin align-middle"></span>
                Yükleniyor…
            </div>
        @endif
    </main>

    @include('mobile.partials.bottom-nav', ['active' => 'tarifeler'])
</div>

<style>
    .no-scrollbar::-webkit-scrollbar{ display:none; }
    .no-scrollbar{ -ms-overflow-style:none; scrollbar-width:none; }
    .chipf{ flex:none; cursor:pointer; }
    .chipf span{ display:inline-block; padding:.4rem .85rem; border-radius:9999px; font-size:.85rem;
        font-weight:600; white-space:nowrap; background:#fff; color:var(--muted); border:1px solid var(--line); transition:.15s; }
    .chipf .peer:checked + span{ background:var(--brand); color:#fff; border-color:transparent;
        box-shadow:0 8px 18px -10px rgba(108,75,246,.7); }
</style>
<script>
    function setSort(val){
        document.getElementById('sortInput').value = val;
        document.getElementById('filterForm').submit();
    }

    // Sonsuz kaydırma: alta yaklaşınca sonraki sayfayı çek, kartları ekle.
    (function () {
        const sentinel = document.getElementById('loadMore');
        const list = document.getElementById('tariffList');
        if (!sentinel || !list) return;

        let loading = false;
        const hasMore = () => sentinel.dataset.hasMore === '1';
        if (hasMore()) sentinel.classList.remove('hidden');

        async function loadNext() {
            if (loading || !hasMore()) return;
            loading = true;

            const params = new URLSearchParams(window.location.search);
            params.set('page', sentinel.dataset.nextPage);
            params.set('partial', '1');

            try {
                const res = await fetch(window.location.pathname + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                list.insertAdjacentHTML('beforeend', data.html);
                sentinel.dataset.nextPage = data.nextPage;
                sentinel.dataset.hasMore = data.hasMore ? '1' : '0';
                if (!data.hasMore) sentinel.classList.add('hidden');
            } catch (e) { /* sessiz */ }
            finally { loading = false; }
        }

        const io = new IntersectionObserver((entries) => {
            if (entries.some(e => e.isIntersecting)) loadNext();
        }, { rootMargin: '600px 0px' });
        io.observe(sentinel);
    })();
</script>
@endsection
