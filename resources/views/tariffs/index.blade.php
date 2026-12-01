@extends('layouts.app')

@section('title', 'Tüm Tarifeler')
@section('meta_description', 'Türkiye mobil tarifelerini operatör, internet ve fiyata göre filtreleyip karşılaştır.')

@section('content')
    <h1 class="text-2xl font-extrabold text-slate-900 mb-1">Tüm Tarifeler</h1>
    <p class="text-slate-500 mb-6">Kriterlerine göre süz, sana en uygununu bul.</p>

    <div class="grid md:grid-cols-[260px_1fr] gap-6">
        {{-- Filtre paneli --}}
        <aside class="bg-white rounded-xl border border-slate-200 p-4 h-fit md:sticky md:top-20">
            <form method="GET" action="{{ route('tariffs.index') }}" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Operatör</label>
                    <select name="operator" class="w-full border border-slate-300 rounded-lg px-2 py-1.5 text-sm">
                        <option value="">Tümü</option>
                        @foreach($operators as $op)
                            <option value="{{ $op->slug }}" @selected(request('operator') === $op->slug)>{{ $op->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Fatura Tipi</label>
                    <select name="type" class="w-full border border-slate-300 rounded-lg px-2 py-1.5 text-sm">
                        <option value="">Tümü</option>
                        <option value="faturali" @selected(request('type') === 'faturali')>Faturalı</option>
                        <option value="faturasiz" @selected(request('type') === 'faturasiz')>Faturasız (Hazır Kart)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">En az internet (GB)</label>
                    <input type="number" name="min_gb" value="{{ request('min_gb') }}" min="0" step="1"
                           placeholder="örn. 20"
                           class="w-full border border-slate-300 rounded-lg px-2 py-1.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">En fazla fiyat (₺)</label>
                    <input type="number" name="max_price" value="{{ request('max_price') }}" min="0" step="10"
                           placeholder="örn. 300"
                           class="w-full border border-slate-300 rounded-lg px-2 py-1.5 text-sm">
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="has_5g" value="1" @checked(request('has_5g')) class="rounded">
                    Sadece 5G
                </label>

                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="no_commitment" value="1" @checked(request('no_commitment')) class="rounded">
                    Taahhütsüz
                </label>

                <div class="pt-2 space-y-2">
                    <button type="submit"
                            class="w-full bg-indigo-600 text-white text-sm font-semibold rounded-lg py-2 hover:bg-indigo-700">
                        Filtrele
                    </button>
                    <a href="{{ route('tariffs.index') }}"
                       class="block text-center text-xs text-slate-400 hover:text-slate-600">Filtreleri temizle</a>
                </div>
            </form>
        </aside>

        {{-- Sonuçlar --}}
        <div>
            <div class="flex items-center justify-between mb-3">
                <span class="text-sm text-slate-500">{{ $tariffs->total() }} tarife bulundu</span>
                <form method="GET" action="{{ route('tariffs.index') }}">
                    @foreach(request()->except(['sort', 'page']) as $k => $v)
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endforeach
                    <select name="sort" onchange="this.form.submit()"
                            class="border border-slate-300 rounded-lg px-2 py-1.5 text-sm">
                        <option value="price_asc" @selected(request('sort','price_asc')==='price_asc')>En ucuz</option>
                        <option value="price_desc" @selected(request('sort')==='price_desc')>En pahalı</option>
                        <option value="gb_desc" @selected(request('sort')==='gb_desc')>En çok internet</option>
                        <option value="per_gb_asc" @selected(request('sort')==='per_gb_asc')>GB başına en ucuz</option>
                    </select>
                </form>
            </div>

            <div class="space-y-3">
                @forelse($tariffs as $tariff)
                    @include('partials.tariff-card', ['tariff' => $tariff])
                @empty
                    <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-400">
                        Bu kriterlere uyan tarife bulunamadı. Filtreleri gevşetmeyi dene.
                    </div>
                @endforelse
            </div>

            <div class="mt-6">
                {{ $tariffs->links() }}
            </div>
        </div>
    </div>
@endsection
