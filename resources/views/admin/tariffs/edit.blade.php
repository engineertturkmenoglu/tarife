@extends('admin.layouts.app')

@section('title', 'Tarife Düzenle')
@section('heading', 'Tarife Düzenle')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.tariffs.index', ['operator' => $tariff->operator_id, 'type' => $tariff->type]) }}"
           class="text-sm text-slate-500 hover:underline">← Tarifelere dön</a>
    </div>

    {{-- Tarife başlığı + manuel güncelleme (operatör + tür kapsamında) --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 mb-6 flex items-center justify-between flex-wrap gap-3">
        <div>
            <h2 class="font-semibold text-lg">
                {{ $tariff->name }}
                <span class="text-slate-400 font-normal text-base">
                    · {{ $tariff->operator->name }} · {{ $tariff->type === 'faturali' ? 'Faturalı' : 'Faturasız' }}
                </span>
            </h2>
            <p class="text-sm text-slate-500">
                Son güncelleme:
                @if ($tariff->last_scraped_at)
                    <span class="text-slate-700">{{ $tariff->last_scraped_at->format('d.m.Y H:i') }} ({{ $tariff->last_scraped_at->diffForHumans() }})</span>
                @else
                    <span class="text-slate-400">henüz çekilmedi</span>
                @endif
            </p>
        </div>
        <form method="POST" action="{{ route('admin.scrape') }}">
            @csrf
            <input type="hidden" name="operator" value="{{ $tariff->operator->slug }}">
            <input type="hidden" name="type" value="{{ $tariff->type }}">
            <button type="submit"
                    class="bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold px-4 py-2 rounded-lg whitespace-nowrap">
                ⟳ {{ $tariff->type === 'faturali' ? 'Faturalı' : 'Faturasız' }} Tarifeleri Güncelle
            </button>
        </form>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        {{-- Form --}}
        <form method="POST" action="{{ route('admin.tariffs.update', $tariff) }}"
              class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 space-y-5">
            @csrf
            @method('PUT')

            <div class="grid sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium mb-1">Tarife Adı</label>
                    <input type="text" name="name" value="{{ old('name', $tariff->name) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Tür</label>
                    <select name="type" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="faturali" @selected(old('type', $tariff->type) === 'faturali')>Faturalı</option>
                        <option value="faturasiz" @selected(old('type', $tariff->type) === 'faturasiz')>Faturasız</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Operatör</label>
                    <input type="text" value="{{ $tariff->operator->name }}" disabled
                           class="w-full rounded-lg border border-slate-200 bg-slate-50 text-slate-500 px-3 py-2">
                </div>
            </div>

            <hr class="border-slate-100">
            <h3 class="font-semibold text-sm text-slate-500 uppercase tracking-wide">Fiyat</h3>
            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Aylık Ücret (₺)</label>
                    <input type="number" step="0.01" name="monthly_price" value="{{ old('monthly_price', $tariff->monthly_price) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Kampanya Ücreti (₺)</label>
                    <input type="number" step="0.01" name="campaign_price" value="{{ old('campaign_price', $tariff->campaign_price) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Kampanya (ay)</label>
                    <input type="number" name="campaign_months" value="{{ old('campaign_months', $tariff->campaign_months) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Taahhütlü Ücret (₺)</label>
                    <input type="number" step="0.01" name="price_with_commitment" value="{{ old('price_with_commitment', $tariff->price_with_commitment) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Taahhütsüz Ücret (₺)</label>
                    <input type="number" step="0.01" name="price_no_commitment" value="{{ old('price_no_commitment', $tariff->price_no_commitment) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <p class="text-xs text-slate-400 -mt-2">İkisi de dolu ve farklıysa kullanıcıya çift fiyat (taahhütlü + taahhütsüz) gösterilir.</p>

            <hr class="border-slate-100">
            <h3 class="font-semibold text-sm text-slate-500 uppercase tracking-wide">İçerik</h3>
            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">İnternet (GB)</label>
                    <input type="number" step="0.01" name="internet_gb" value="{{ old('internet_gb', $tariff->internet_gb) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <label class="flex items-center gap-2 text-sm mt-2">
                        <input type="checkbox" name="is_unlimited_data" value="1" @checked(old('is_unlimited_data', $tariff->is_unlimited_data))> Sınırsız
                    </label>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Dakika</label>
                    <input type="number" name="voice_minutes" value="{{ old('voice_minutes', $tariff->voice_minutes) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <label class="flex items-center gap-2 text-sm mt-2">
                        <input type="checkbox" name="is_unlimited_voice" value="1" @checked(old('is_unlimited_voice', $tariff->is_unlimited_voice))> Sınırsız
                    </label>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">SMS</label>
                    <input type="number" name="sms_count" value="{{ old('sms_count', $tariff->sms_count) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <label class="flex items-center gap-2 text-sm mt-2">
                        <input type="checkbox" name="is_unlimited_sms" value="1" @checked(old('is_unlimited_sms', $tariff->is_unlimited_sms))> Sınırsız
                    </label>
                </div>
            </div>

            <div class="flex flex-wrap gap-6 pt-2">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="has_5g" value="1" @checked(old('has_5g', $tariff->has_5g))> 5G destekli
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="has_commitment" value="1" @checked(old('has_commitment', $tariff->has_commitment))> Taahhütlü
                </label>
                <div class="flex items-center gap-2 text-sm">
                    <span>Taahhüt (ay):</span>
                    <input type="number" name="commitment_months" value="{{ old('commitment_months', $tariff->commitment_months) }}"
                           class="w-20 rounded-lg border border-slate-300 px-2 py-1">
                </div>
            </div>

            <hr class="border-slate-100">
            <div>
                <label class="block text-sm font-medium mb-1">Affiliate / Yönlendirme URL</label>
                <input type="url" name="affiliate_url" value="{{ old('affiliate_url', $tariff->affiliate_url) }}"
                       placeholder="https://..." class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <label class="flex items-center gap-2 text-sm font-medium">
                <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $tariff->is_published))>
                Yayında (kullanıcılara göster)
            </label>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold px-5 py-2.5 rounded-lg">
                    Kaydet
                </button>
                <span class="text-xs text-slate-400">₺/GB ve etkin fiyat kayıtta otomatik hesaplanır.</span>
            </div>
        </form>

        {{-- Yan panel --}}
        <div class="space-y-6">
            <div class="bg-white rounded-xl border border-slate-200 p-5 text-sm space-y-2">
                <h3 class="font-semibold mb-2">Bilgi</h3>
                <div class="flex justify-between"><span class="text-slate-500">Durum</span>
                    <span>{{ $tariff->is_active ? 'Aktif' : 'Pasif' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Etkin Fiyat</span>
                    <span>{{ number_format((float) $tariff->effective_price, 2) }} ₺</span></div>
                <div class="flex justify-between"><span class="text-slate-500">₺/GB</span>
                    <span>{{ $tariff->price_per_gb ? number_format((float) $tariff->price_per_gb, 2) : '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Dış ID</span>
                    <span class="font-mono text-xs">{{ $tariff->external_id ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Son çekim</span>
                    <span>{{ $tariff->last_scraped_at?->diffForHumans() ?? '—' }}</span></div>
                @if ($tariff->source_url)
                    <a href="{{ $tariff->source_url }}" target="_blank" class="text-indigo-600 hover:underline block pt-1">Kaynak sayfa ↗</a>
                @endif
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <h3 class="font-semibold mb-3 text-sm">Değişiklik Geçmişi</h3>
                @forelse ($tariff->changes->sortByDesc('changed_at')->take(10) as $change)
                    <div class="text-xs border-b border-slate-100 py-2 last:border-0">
                        <span class="font-mono">{{ $change->field }}</span>:
                        <span class="text-rose-500 line-through">{{ $change->old_value ?? '∅' }}</span> →
                        <span class="text-emerald-600">{{ $change->new_value ?? '∅' }}</span>
                        <div class="text-slate-400">{{ $change->changed_at?->diffForHumans() }}</div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Değişiklik kaydı yok.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('admin.tariffs.destroy', $tariff) }}"
                  onsubmit="return confirm('Bu tarife silinsin mi?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="w-full text-sm text-rose-600 border border-rose-200 hover:bg-rose-50 rounded-lg py-2">
                    Tarifeyi Sil
                </button>
            </form>
        </div>
    </div>
@endsection
