@extends('admin.layouts.app')

@section('title', 'Tarifeler')
@section('heading', 'Tarifeler')

@section('content')
    {{-- Operatör + tür sayfası başlığı: son güncelleme + manuel güncelle --}}
    @if ($filterOperator)
        <div class="bg-white rounded-xl border border-slate-200 p-5 mb-5 flex items-center justify-between flex-wrap gap-3">
            <div>
                <h2 class="font-semibold text-lg">
                    {{ $filterOperator->name }}
                    <span class="text-slate-400 font-normal">· {{ request('type') === 'faturali' ? 'Faturalı' : 'Faturasız' }}</span>
                </h2>
                <p class="text-sm text-slate-500">
                    Son güncelleme:
                    @if ($lastScrapedAt)
                        <span class="text-slate-700">{{ $lastScrapedAt->format('d.m.Y H:i') }} ({{ $lastScrapedAt->diffForHumans() }})</span>
                    @else
                        <span class="text-slate-400">henüz çekilmedi</span>
                    @endif
                </p>
            </div>
            <form method="POST" action="{{ route('admin.scrape') }}">
                @csrf
                <input type="hidden" name="operator" value="{{ $filterOperator->slug }}">
                <input type="hidden" name="type" value="{{ request('type') }}">
                <button type="submit"
                        class="bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold px-4 py-2 rounded-lg whitespace-nowrap">
                    ⟳ {{ request('type') === 'faturali' ? 'Faturalı' : 'Faturasız' }} Tarifeleri Güncelle
                </button>
            </form>
        </div>
    @endif

    {{-- Filtreler --}}
    <form method="GET" class="flex flex-wrap items-end gap-3 mb-5 bg-white rounded-xl border border-slate-200 p-4">
        <div>
            <label class="block text-xs text-slate-500 mb-1">Durum</label>
            <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Tümü</option>
                @foreach (['pending' => 'Onay Bekleyen', 'published' => 'Yayında', 'inactive' => 'Pasif'] as $val => $label)
                    <option value="{{ $val }}" @selected(request('status') === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Operatör</label>
            <select name="operator" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Tümü</option>
                @foreach ($operators as $op)
                    <option value="{{ $op->id }}" @selected((int) request('operator') === $op->id)>{{ $op->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Tür</label>
            <select name="type" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Tümü</option>
                @foreach (['faturali' => 'Faturalı', 'faturasiz' => 'Faturasız'] as $val => $label)
                    <option value="{{ $val }}" @selected(request('type') === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-[160px]">
            <label class="block text-xs text-slate-500 mb-1">Ara</label>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Tarife adı..."
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <button class="bg-slate-800 hover:bg-slate-700 text-white text-sm px-4 py-2 rounded-lg">Filtrele</button>
        <a href="{{ route('admin.tariffs.index') }}" class="text-sm text-slate-500 hover:underline px-2 py-2">Temizle</a>
    </form>

    {{-- Tablo + toplu işlem --}}
    <form method="POST" action="{{ route('admin.tariffs.bulk-publish') }}">
        @csrf
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-4 py-2.5 border-b border-slate-200 flex items-center justify-between">
                <span class="text-sm text-slate-500">{{ $tariffs->total() }} tarife</span>
                <button type="submit"
                        class="text-sm bg-emerald-600 hover:bg-emerald-500 text-white px-3 py-1.5 rounded-lg">
                    Seçilenleri Yayınla
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-left">
                        <tr>
                            <th class="px-4 py-2 w-8"><input type="checkbox" id="check-all"></th>
                            <th class="px-4 py-2">Tarife</th>
                            <th class="px-4 py-2">Operatör</th>
                            <th class="px-4 py-2 text-right">Fiyat</th>
                            <th class="px-4 py-2 text-right">İnternet</th>
                            <th class="px-4 py-2 text-right">₺/GB</th>
                            <th class="px-4 py-2 text-center">Durum</th>
                            <th class="px-4 py-2 text-right">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tariffs as $tariff)
                            <tr class="border-t border-slate-100 hover:bg-slate-50">
                                <td class="px-4 py-2.5">
                                    <input type="checkbox" name="ids[]" value="{{ $tariff->id }}" class="row-check">
                                </td>
                                <td class="px-4 py-2.5">
                                    <a href="{{ route('admin.tariffs.edit', $tariff) }}" class="font-medium text-indigo-600 hover:underline">
                                        {{ $tariff->name }}
                                    </a>
                                    <div class="text-xs text-slate-400">{{ ucfirst($tariff->type) }}@if($tariff->has_5g) · 5G @endif</div>
                                </td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $tariff->operator->name }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    {{ number_format((float) $tariff->effective_price, 2) }} ₺
                                    @if ($tariff->campaign_price)
                                        <div class="text-xs text-slate-400 line-through">{{ number_format((float) $tariff->monthly_price, 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    {{ $tariff->is_unlimited_data ? 'Sınırsız' : (rtrim(rtrim(number_format((float) $tariff->internet_gb, 2), '0'), '.').' GB') }}
                                </td>
                                <td class="px-4 py-2.5 text-right text-slate-600">
                                    {{ $tariff->price_per_gb ? number_format((float) $tariff->price_per_gb, 2) : '—' }}
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    @if (! $tariff->is_active)
                                        <span class="text-xs px-2 py-0.5 rounded-full bg-slate-200 text-slate-600">Pasif</span>
                                    @elseif ($tariff->is_published)
                                        <span class="text-xs px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">Yayında</span>
                                    @else
                                        <span class="text-xs px-2 py-0.5 rounded-full bg-amber-100 text-amber-700">Bekliyor</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <button type="submit" formaction="{{ route('admin.tariffs.toggle', $tariff) }}" formmethod="POST"
                                            class="text-xs px-2.5 py-1 rounded-lg {{ $tariff->is_published ? 'bg-amber-100 text-amber-700 hover:bg-amber-200' : 'bg-emerald-600 text-white hover:bg-emerald-500' }}">
                                        {{ $tariff->is_published ? 'Kaldır' : 'Yayınla' }}
                                    </button>
                                    <a href="{{ route('admin.tariffs.edit', $tariff) }}"
                                       class="text-xs px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200">Düzenle</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-10 text-center text-slate-400">Tarife bulunamadı.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </form>

    <div class="mt-4">{{ $tariffs->links() }}</div>

    <script>
        document.getElementById('check-all')?.addEventListener('change', function (e) {
            document.querySelectorAll('.row-check').forEach(c => c.checked = e.target.checked);
        });
    </script>
@endsection
