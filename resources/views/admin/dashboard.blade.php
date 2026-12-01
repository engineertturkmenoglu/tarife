@extends('admin.layouts.app')

@section('title', 'Panel')
@section('heading', 'Yönetim Paneli')

@section('content')
    {{-- İstatistik kartları --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        @php
            $cards = [
                ['Operatör', $stats['operators'], $stats['operators_active'].' aktif', 'bg-white'],
                ['Toplam Tarife', $stats['tariffs'], $stats['inactive'].' pasif', 'bg-white'],
                ['Yayında', $stats['published'], 'kullanıcıya görünür', 'bg-emerald-50'],
                ['Onay Bekleyen', $stats['pending'], 'incelenmeli', 'bg-amber-50'],
            ];
        @endphp
        @foreach ($cards as [$label, $value, $sub, $bg])
            <div class="{{ $bg }} rounded-xl border border-slate-200 p-5">
                <div class="text-sm text-slate-500">{{ $label }}</div>
                <div class="text-3xl font-bold mt-1">{{ $value }}</div>
                <div class="text-xs text-slate-400 mt-1">{{ $sub }}</div>
            </div>
        @endforeach
    </div>

    {{-- Veri çekme --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 mb-8">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h2 class="font-semibold">Veri Çekimi</h2>
                <p class="text-sm text-slate-500">Tüm operatörlerin tarifelerini şimdi yeniden çek.</p>
            </div>
            <form method="POST" action="{{ route('admin.scrape') }}">
                @csrf
                <button type="submit"
                        class="bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold px-4 py-2 rounded-lg">
                    ⟳ Tümünü Çek
                </button>
            </form>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-8">
        {{-- Onay bekleyen tarifeler --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
                <h2 class="font-semibold">Onay Bekleyen Tarifeler</h2>
                <a href="{{ route('admin.tariffs.index', ['status' => 'pending']) }}"
                   class="text-sm text-indigo-600 hover:underline">Tümü →</a>
            </div>
            @forelse ($pendingTariffs as $tariff)
                <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-medium truncate">{{ $tariff->name }}</div>
                        <div class="text-xs text-slate-400">{{ $tariff->operator->name }} · {{ number_format((float) $tariff->effective_price, 2) }} ₺</div>
                    </div>
                    <form method="POST" action="{{ route('admin.tariffs.toggle', $tariff) }}">
                        @csrf
                        <button class="text-xs bg-emerald-600 hover:bg-emerald-500 text-white px-3 py-1.5 rounded-lg">Yayınla</button>
                    </form>
                </div>
            @empty
                <div class="px-5 py-8 text-center text-sm text-slate-400">Onay bekleyen tarife yok 🎉</div>
            @endforelse
        </div>

        {{-- Son değişiklikler --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-200">
                <h2 class="font-semibold">Son Değişiklikler</h2>
            </div>
            @forelse ($recentChanges as $change)
                <div class="px-5 py-3 border-b border-slate-100 text-sm">
                    <div class="font-medium truncate">{{ $change->tariff?->name ?? '—' }}</div>
                    <div class="text-xs text-slate-500">
                        <span class="font-mono">{{ $change->field }}</span>:
                        <span class="text-rose-500 line-through">{{ $change->old_value ?? '∅' }}</span>
                        →
                        <span class="text-emerald-600">{{ $change->new_value ?? '∅' }}</span>
                    </div>
                    <div class="text-xs text-slate-400">{{ $change->changed_at?->diffForHumans() }}</div>
                </div>
            @empty
                <div class="px-5 py-8 text-center text-sm text-slate-400">Henüz değişiklik kaydı yok.</div>
            @endforelse
        </div>
    </div>
@endsection
