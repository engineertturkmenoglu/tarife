@extends('layouts.app')

@section('title', $operator->name . ' Tarifeleri')
@section('meta_description', $operator->name . ' mobil tarifeleri: ' . $stats['count'] . ' tarife, en ucuzu ' . number_format((float) $stats['cheapest'], 2, ',', '.') . ' ₺/ay. Fiyat ve özelliklere göre karşılaştır.')

@section('content')
    {{-- Breadcrumb --}}
    <nav class="text-sm text-slate-400 mb-4 flex flex-wrap items-center gap-1.5">
        <a href="{{ route('home') }}" class="hover:text-indigo-600">Ana Sayfa</a> <span>›</span>
        <a href="{{ route('tariffs.index') }}" class="hover:text-indigo-600">Tarifeler</a> <span>›</span>
        <span class="text-slate-600">{{ $operator->name }}</span>
    </nav>

    {{-- Operatör başlık + özet --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 mb-6">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $operator->name }}</h1>
                <p class="text-slate-500 mt-1">{{ $stats['count'] }} yayında tarife</p>
            </div>
            @if($operator->website_url)
                <a href="{{ $operator->website_url }}" target="_blank" rel="nofollow noopener"
                   class="text-sm font-semibold text-indigo-600 hover:underline">Resmi site ↗</a>
            @endif
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-5">
            @php
                $cards = [
                    ['En ucuz', $stats['cheapest'] ? number_format((float) $stats['cheapest'], 2, ',', '.') . ' ₺' : '—'],
                    ['En çok internet', $stats['has_unlimited'] ? 'Sınırsız' : ($stats['max_gb'] ? rtrim(rtrim((string) $stats['max_gb'], '0'), '.') . ' GB' : '—')],
                    ['5G', $stats['has_5g'] ? 'Var' : 'Yok'],
                    ['Tarife sayısı', $stats['count']],
                ];
            @endphp
            @foreach($cards as [$label, $value])
                <div class="bg-slate-50 rounded-xl p-3 text-center">
                    <div class="text-xs text-slate-400">{{ $label }}</div>
                    <div class="font-bold text-slate-900 mt-0.5">{{ $value }}</div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Tarife listesi --}}
    <div class="flex items-center justify-between mb-3">
        <h2 class="text-lg font-bold text-slate-900">Tüm {{ $operator->name }} Tarifeleri</h2>
        <a href="{{ route('tariffs.index', ['operator' => $operator->slug]) }}"
           class="text-sm text-indigo-600 hover:underline">Filtrele →</a>
    </div>

    <div class="space-y-3">
        @forelse($tariffs as $tariff)
            @include('partials.tariff-card', ['tariff' => $tariff])
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-400">
                Bu operatörün yayında tarifesi yok.
            </div>
        @endforelse
    </div>
@endsection
