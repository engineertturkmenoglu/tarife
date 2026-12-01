@extends('layouts.app')

@php
    $price = $tariff->priceDisplay();
    $fmtTl = fn ($v) => number_format((float) $v, 2, ',', '.');
    $gbText = $tariff->is_unlimited_data ? 'Sınırsız' : rtrim(rtrim((string) $tariff->internet_gb, '0'), '.') . ' GB';
    $voiceText = $tariff->is_unlimited_voice ? 'Sınırsız' : ($tariff->voice_minutes ? number_format($tariff->voice_minutes, 0, ',', '.') . ' dk' : '—');
    $smsText = $tariff->is_unlimited_sms ? 'Sınırsız' : ($tariff->sms_count ? number_format($tariff->sms_count, 0, ',', '.') . ' SMS' : '—');
@endphp

@section('title', $tariff->name . ' — ' . $tariff->operator->name)
@section('meta_description', $tariff->operator->name . ' ' . $tariff->name . ': ' . $gbText . ' internet, ' . number_format((float) $tariff->effective_price, 2, ',', '.') . ' ₺/ay. Özellikleri, fiyat geçmişi ve benzer tarifeler.')

@section('content')
    {{-- Breadcrumb --}}
    <nav class="text-sm text-slate-400 mb-4 flex flex-wrap items-center gap-1.5">
        <a href="{{ route('home') }}" class="hover:text-indigo-600">Ana Sayfa</a> <span>›</span>
        <a href="{{ route('tariffs.index') }}" class="hover:text-indigo-600">Tarifeler</a> <span>›</span>
        <a href="{{ route('operators.show', $tariff->operator) }}" class="hover:text-indigo-600">{{ $tariff->operator->name }}</a> <span>›</span>
        <span class="text-slate-600">{{ $tariff->name }}</span>
    </nav>

    <div class="grid lg:grid-cols-[1fr_320px] gap-6 items-start">
        {{-- Sol: ana içerik --}}
        <div class="space-y-6">
            {{-- Başlık --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <div class="flex items-start justify-between gap-4 flex-wrap">
                    <div>
                        <a href="{{ route('operators.show', $tariff->operator) }}"
                           class="text-sm font-semibold text-indigo-600 hover:underline">{{ $tariff->operator->name }}</a>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">{{ $tariff->name }}</h1>
                        <div class="flex flex-wrap gap-2 mt-3">
                            <span class="text-xs font-semibold bg-slate-100 text-slate-600 px-2 py-1 rounded">
                                {{ $tariff->type === 'faturali' ? 'Faturalı' : 'Faturasız' }}
                            </span>
                            @if($tariff->has_5g)
                                <span class="text-xs font-bold bg-violet-100 text-violet-700 px-2 py-1 rounded">5G</span>
                            @endif
                            @unless($tariff->has_commitment)
                                <span class="text-xs font-bold bg-emerald-100 text-emerald-700 px-2 py-1 rounded">TAAHHÜTSÜZ</span>
                            @endunless
                            @if($tariff->min_age && $tariff->max_age)
                                <span class="text-xs font-semibold bg-amber-100 text-amber-700 px-2 py-1 rounded">
                                    {{ $tariff->min_age }}-{{ $tariff->max_age }} yaş
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Sıralama rozetleri --}}
                @if(count($badges))
                    <div class="mt-5 pt-5 border-t border-slate-100">
                        <div class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-2">Bu tarife öne çıkıyor</div>
                        <div class="flex flex-wrap gap-2">
                            @foreach($badges as $badge)
                                <a href="{{ route('ranking', $badge['key']) }}"
                                   class="inline-flex items-center gap-1.5 text-sm bg-indigo-50 text-indigo-700 hover:bg-indigo-100 px-3 py-1.5 rounded-lg">
                                    <span class="font-bold">#{{ $badge['position'] }}</span> {{ $badge['title'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Özellik tablosu --}}
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 font-bold text-slate-900">Tarife İçeriği</div>
                <dl class="divide-y divide-slate-100">
                    @php
                        $rows = [
                            ['📶 İnternet', $gbText],
                            ['📞 Konuşma', $voiceText],
                            ['💬 SMS', $smsText],
                            ['🚀 5G', $tariff->has_5g ? 'Var' : 'Yok'],
                            ['📝 Taahhüt', $tariff->has_commitment ? ($tariff->commitment_months ? $tariff->commitment_months . ' ay' : 'Var') : 'Yok'],
                            ['⚖️ GB başına', $tariff->price_per_gb ? number_format((float) $tariff->price_per_gb, 2, ',', '.') . ' ₺/GB' : '—'],
                        ];
                    @endphp
                    @foreach($rows as [$label, $value])
                        <div class="px-6 py-3 flex items-center justify-between text-sm">
                            <dt class="text-slate-500">{{ $label }}</dt>
                            <dd class="font-semibold text-slate-900">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            {{-- Fiyat geçmişi --}}
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 font-bold text-slate-900">Fiyat & Değişiklik Geçmişi</div>
                @forelse($history as $change)
                    <div class="px-6 py-3 border-b border-slate-50 last:border-0 text-sm flex items-center justify-between gap-3">
                        <div>
                            <span class="font-mono text-xs text-slate-400">{{ $change->field }}</span>
                            <span class="text-rose-500 line-through ml-1">{{ $change->old_value ?? '∅' }}</span>
                            <span class="mx-1 text-slate-400">→</span>
                            <span class="text-emerald-600 font-semibold">{{ $change->new_value ?? '∅' }}</span>
                        </div>
                        <span class="text-xs text-slate-400 whitespace-nowrap">{{ $change->changed_at?->diffForHumans() }}</span>
                    </div>
                @empty
                    <div class="px-6 py-6 text-sm text-slate-400">Bu tarife eklendiğinden beri fiyatı değişmedi.</div>
                @endforelse
            </div>

            {{-- Benzer tarifeler --}}
            @if($related->isNotEmpty())
                <div>
                    <h2 class="text-lg font-bold text-slate-900 mb-3">{{ $tariff->operator->name }} — Benzer Tarifeler</h2>
                    <div class="space-y-3">
                        @foreach($related as $r)
                            @include('partials.tariff-card', ['tariff' => $r])
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Sağ: fiyat & CTA (yapışkan) --}}
        <aside class="lg:sticky lg:top-20">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 text-center">
                @if($price['mode'] === 'dual')
                    <div class="text-4xl font-extrabold text-indigo-600">{{ $fmtTl($price['primary']) }} ₺</div>
                    <div class="text-sm text-amber-600 mt-1">taahhütlü{{ $price['months'] ? ' · '.$price['months'].' ay' : '' }}</div>
                    <div class="text-sm text-slate-500 mt-2 pt-2 border-t border-slate-100">
                        Taahhütsüz <span class="font-semibold text-slate-700">{{ $fmtTl($price['no_commitment']) }} ₺</span> / ay
                    </div>
                @elseif($price['mode'] === 'campaign')
                    <div class="text-sm text-slate-400 line-through">{{ $fmtTl($price['strike']) }} ₺</div>
                    <div class="text-4xl font-extrabold text-indigo-600">{{ $fmtTl($price['primary']) }} ₺</div>
                    <div class="text-sm text-amber-600 mt-1">ilk {{ $price['months'] }} ay · sonra {{ $fmtTl($price['strike']) }} ₺</div>
                @else
                    <div class="text-4xl font-extrabold text-slate-900">{{ $fmtTl($price['primary']) }} ₺</div>
                    <div class="text-sm text-slate-400 mt-1">/ ay</div>
                @endif

                <a href="{{ route('tariff.go', $tariff) }}" target="_blank" rel="nofollow noopener"
                   class="block mt-5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 rounded-xl transition">
                    {{ $tariff->operator->name }}'a Git →
                </a>
                <p class="text-xs text-slate-400 mt-3">Operatörün resmi sayfasına yönlendirilirsiniz.</p>

                <a href="{{ route('compare') }}?ids={{ $tariff->id }}"
                   class="block mt-3 text-sm text-indigo-600 hover:underline">Karşılaştırmaya ekle</a>
            </div>
        </aside>
    </div>
@endsection
