@extends('mobile.layout')

@section('title', $tariff->name.' — '.$tariff->operator->name)

@php
    $price = $tariff->priceDisplay();
    $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    $gbText = $tariff->is_unlimited_data ? 'Sınırsız' : $fmt($tariff->internet_gb).' GB';
    $voiceText = $tariff->is_unlimited_voice ? 'Sınırsız' : ($tariff->voice_minutes ? number_format($tariff->voice_minutes, 0, ',', '.').' dk' : '—');
    $smsText = $tariff->is_unlimited_sms ? 'Sınırsız' : ($tariff->sms_count ? number_format($tariff->sms_count, 0, ',', '.').' SMS' : '—');
    $specs = [
        ['📶', 'İnternet', $gbText],
        ['📞', 'Konuşma', $voiceText],
        ['💬', 'SMS', $smsText],
        ['🚀', '5G', $tariff->has_5g ? 'Var' : 'Yok'],
        ['📝', 'Taahhüt', $tariff->has_commitment ? ($tariff->commitment_months ? $tariff->commitment_months.' ay' : 'Var') : 'Yok'],
        ['⚖️', 'GB başına', $tariff->price_per_gb ? $fmt($tariff->price_per_gb).' ₺/GB' : '—'],
    ];
@endphp

@section('content')
<div class="flex flex-col min-h-screen">

    <header class="safe-t px-5 pb-2 flex items-center gap-3">
        <a href="{{ route('mobile.tariffs') }}"
           class="shrink-0 w-10 h-10 rounded-full bg-white border border-[var(--line)] text-[var(--muted)] text-lg flex items-center justify-center active:scale-95 transition">‹</a>
        <span class="logo mx-auto"><span class="mark">≈</span><span class="grad-text">tarife</span></span>
        @php $heartPath = 'M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z'; @endphp
        @auth
            <button type="button" class="fav-btn shrink-0 w-10 h-10"
                    data-fav-toggle data-fav-url="{{ route('mobile.favorites.toggle', $tariff) }}"
                    data-faved="{{ $faved ? '1' : '0' }}" aria-label="Favori">
                <svg width="24" height="24" viewBox="0 0 24 24" stroke-width="1.7"><path d="{{ $heartPath }}"/></svg>
            </button>
        @else
            <a href="{{ route('mobile.login', ['return' => '/'.request()->path()]) }}" class="fav-btn shrink-0 w-10 h-10" aria-label="Favori">
                <svg width="24" height="24" viewBox="0 0 24 24" stroke-width="1.7"><path d="{{ $heartPath }}"/></svg>
            </a>
        @endauth
    </header>

    <main class="flex-1 px-5 pb-40">
        {{-- Başlık --}}
        <div class="pop">
            <div class="text-sm font-semibold text-[var(--brand)]">{{ $tariff->operator->name }}</div>
            <h1 class="text-[1.8rem] font-extrabold leading-tight tracking-tight mt-0.5">{{ $tariff->name }}</h1>
            <div class="flex flex-wrap gap-2 mt-3">
                <span class="pill">{{ $tariff->type === 'faturali' ? 'Faturalı' : 'Faturasız' }}</span>
                @if($tariff->has_5g)
                    <span class="pill" style="background:rgba(108,75,246,.1); color:var(--brand); border-color:transparent;">5G</span>
                @endif
                @unless($tariff->has_commitment)
                    <span class="pill" style="background:rgba(15,207,160,.12); color:var(--mint-ink); border-color:transparent;">Taahhütsüz</span>
                @endunless
                @if($tariff->min_age && $tariff->max_age)
                    <span class="pill">{{ $tariff->min_age }}-{{ $tariff->max_age }} yaş</span>
                @endif
            </div>
        </div>

        {{-- Fiyat + CTA --}}
        <div class="rise card mt-5 p-5 text-center">
            @if($price['mode'] === 'dual')
                <div class="text-4xl font-extrabold grad-text leading-tight">{{ $fmt($price['primary']) }} ₺</div>
                <div class="text-sm text-amber-600 mt-1">taahhütlü{{ $price['months'] ? ' · '.$price['months'].' ay' : '' }}</div>
                <div class="text-sm text-[var(--muted)] mt-2 pt-2 border-t border-[var(--line)]">
                    Taahhütsüz <span class="font-bold">{{ $fmt($price['no_commitment']) }} ₺</span> / ay
                </div>
            @elseif($price['mode'] === 'campaign')
                <div class="text-sm text-slate-400 line-through">{{ $fmt($price['strike']) }} ₺</div>
                <div class="text-4xl font-extrabold grad-text leading-tight">{{ $fmt($price['primary']) }} ₺</div>
                <div class="text-sm text-amber-600 mt-1">ilk {{ $price['months'] }} ay · sonra {{ $fmt($price['strike']) }} ₺</div>
            @else
                <div class="text-4xl font-extrabold leading-tight">{{ $fmt($price['primary']) }} ₺</div>
                <div class="text-sm text-[var(--muted)] mt-1">/ ay</div>
            @endif

            <a href="{{ route('tariff.go', $tariff) }}" target="_blank" rel="nofollow noopener"
               class="btn btn-grad mt-5">{{ $tariff->operator->name }}'a Git →</a>

            @auth
                <button type="button" class="btn fav-cta mt-2" style="border:1.5px solid var(--line); background:#fff;"
                        data-fav-toggle data-fav-url="{{ route('mobile.favorites.toggle', $tariff) }}"
                        data-faved="{{ $faved ? '1' : '0' }}">
                    <span class="inline-flex items-center justify-center gap-2">
                        <svg width="20" height="20" viewBox="0 0 24 24" stroke-width="1.7"><path d="{{ $heartPath }}"/></svg>
                        <span class="fav-off">Favorilere ekle</span>
                        <span class="fav-on">Favorilerde ✓</span>
                    </span>
                </button>
            @else
                <a href="{{ route('mobile.login', ['return' => '/'.request()->path()]) }}"
                   class="btn fav-cta mt-2" style="border:1.5px solid var(--line); background:#fff;">
                    <span class="inline-flex items-center justify-center gap-2">
                        <svg width="20" height="20" viewBox="0 0 24 24" stroke-width="1.7"><path d="{{ $heartPath }}"/></svg>
                        Favorilere ekle
                    </span>
                </a>
            @endauth

            <p class="text-xs text-[var(--muted)] mt-3">Operatörün resmi sayfasına yönlendirilirsin.</p>
        </div>

        {{-- Öne çıkan sıralamalar --}}
        @if(count($badges))
            <div class="mt-6">
                <div class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wide mb-2">Bu tarife öne çıkıyor</div>
                <div class="flex flex-wrap gap-2">
                    @foreach($badges as $badge)
                        <span class="pill" style="background:rgba(108,75,246,.08); color:var(--brand); border-color:transparent;">
                            <b>#{{ $badge['position'] }}</b> {{ $badge['title'] }}
                        </span>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Tarife içeriği --}}
        <h2 class="font-bold mt-7 mb-3">Tarife içeriği</h2>
        <div class="card overflow-hidden">
            @foreach($specs as $i => [$icon, $label, $value])
                <div class="flex items-center gap-3 p-4 {{ $i > 0 ? 'border-t border-[var(--line)]' : '' }}">
                    <span class="ic">{{ $icon }}</span>
                    <span class="text-sm text-[var(--muted)] flex-1">{{ $label }}</span>
                    <span class="font-bold text-right">{{ $value }}</span>
                </div>
            @endforeach
        </div>

        {{-- Benzer tarifeler --}}
        @if($related->isNotEmpty())
            <h2 class="font-bold mt-7 mb-3">{{ $tariff->operator->name }} — benzer tarifeler</h2>
            <div class="space-y-3">
                @foreach($related as $r)
                    <a href="{{ route('mobile.tariffs.show', $r) }}" class="card p-4 flex items-center gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="font-semibold truncate">{{ $r->name }}</div>
                            <div class="text-sm text-[var(--muted)] mt-0.5">
                                📶 {{ $r->is_unlimited_data ? 'Sınırsız' : $fmt($r->internet_gb).' GB' }}
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-extrabold">{{ $fmt($r->effective_price) }} ₺</div>
                            <span class="text-xs font-bold" style="color:var(--brand);">Detay →</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </main>

    @include('mobile.partials.bottom-nav', ['active' => 'tarifeler'])
</div>
@endsection
