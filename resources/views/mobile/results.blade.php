@extends('mobile.layout')

@section('title', 'Sana en uygun tarifeler')

@php
    /** @var \App\Onboarding\OnboardingProfile $profile */
    $ctaLabel = $profile->isTasima() ? 'Taşımaya başla' : 'Hattı al';
    $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    $winner = $tariffs->first();
@endphp

@section('content')
<div class="flex flex-col min-h-screen">

    <header class="safe-t px-5 pb-3 flex items-center justify-between">
        <span class="logo"><span class="mark">≈</span><span class="grad-text">tarife</span></span>
        <a href="{{ route('mobile.profile') }}{{ ($q = request()->getQueryString()) ? '?'.$q : '' }}"
           class="pill">👤 Profilim</a>
    </header>

    <main class="flex-1 px-5 pb-28">

        @if($tariffs->isEmpty())
            <div class="text-center py-20 pop">
                <div class="text-5xl mb-4">😕</div>
                <h1 class="text-xl font-extrabold mb-2">Uygun tarife bulamadık</h1>
                <p class="text-[var(--muted)] mb-6">Tercihlerini biraz genişletmeyi dene.</p>
                <a href="{{ route('mobile.onboarding') }}" class="btn btn-grad inline-block px-8 w-auto">Baştan dene</a>
            </div>
        @else
            {{-- Tasarruf rozeti (yalnızca taşıma + ödeme bilgisi varsa) --}}
            @if($annualSavings)
                <div class="rise mb-5 rounded-3xl p-5 text-white relative overflow-hidden"
                     style="background:linear-gradient(135deg,#0fcfa0,#0a9e9e);">
                    <div class="text-sm/none opacity-90 mb-1">Tahmini yıllık tasarrufun</div>
                    <div class="text-4xl font-extrabold tracking-tight">~{{ number_format($annualSavings, 0, ',', '.') }} ₺</div>
                    <div class="text-sm opacity-90 mt-1">Şu anki ödemene göre en uygun seçenekle.</div>
                    <div class="absolute -right-6 -bottom-6 text-8xl opacity-20">💰</div>
                </div>
            @endif

            <h1 class="text-[1.7rem] font-extrabold leading-tight tracking-tight mb-1 pop">Sana en uygun tarife</h1>
            <p class="text-[var(--muted)] mb-5">{{ $total }} tarife arasından seçtik.</p>

            {{-- Kazanan kart --}}
            <div class="rise card overflow-hidden mb-7" style="border:1.5px solid transparent; box-shadow:0 0 0 2px var(--brand), 0 26px 50px -28px rgba(108,75,246,.7);">
                <div class="text-white text-center text-xs font-bold py-2 tracking-widest"
                     style="background:linear-gradient(135deg,var(--brand),var(--brand2));">
                    ⭐ SENİN İÇİN EN İYİSİ
                </div>
                <div class="p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="font-extrabold text-lg leading-tight">{{ $winner->name }}</div>
                            <div class="text-[var(--muted)] text-sm">{{ $winner->operator->name }}</div>
                        </div>
                        <div class="text-right shrink-0">
                            @php $wp = $winner->priceDisplay(); @endphp
                            @if($wp['mode'] === 'dual')
                                <div class="text-2xl font-extrabold grad-text">{{ $fmt($wp['primary']) }} ₺</div>
                                <div class="text-[11px] text-amber-600">taahhütlü</div>
                                <div class="text-[11px] text-[var(--muted)]">Taahhütsüz {{ $fmt($wp['no_commitment']) }} ₺</div>
                            @elseif($wp['mode'] === 'campaign')
                                <div class="text-xs text-slate-400 line-through">{{ $fmt($wp['strike']) }} ₺</div>
                                <div class="text-2xl font-extrabold grad-text">{{ $fmt($wp['primary']) }} ₺</div>
                                <div class="text-[11px] text-amber-600">ilk {{ $wp['months'] }} ay</div>
                            @else
                                <div class="text-2xl font-extrabold">{{ $fmt($wp['primary']) }} ₺</div>
                                <div class="text-[11px] text-[var(--muted)]">/ ay</div>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2 mt-4">
                        <span class="pill">📶 <b>{{ $winner->is_unlimited_data ? 'Sınırsız' : $fmt($winner->internet_gb).' GB' }}</b></span>
                        @if($winner->is_unlimited_voice || $winner->voice_minutes)
                            <span class="pill">📞 {{ $winner->is_unlimited_voice ? 'Sınırsız' : number_format($winner->voice_minutes, 0, ',', '.').' dk' }}</span>
                        @endif
                        @if($winner->has_5g)
                            <span class="pill" style="background:rgba(108,75,246,.1); color:var(--brand); border-color:transparent;">5G</span>
                        @endif
                        @unless($winner->has_commitment)
                            <span class="pill" style="background:rgba(15,207,160,.12); color:var(--mint-ink); border-color:transparent;">Taahhütsüz</span>
                        @endunless
                    </div>

                    <a href="{{ route('tariff.go', $winner) }}" target="_blank" rel="noopener"
                       class="btn btn-grad mt-5">{{ $ctaLabel }} →</a>
                </div>
            </div>

            {{-- Diğer tarifeler --}}
            @if($tariffs->count() > 1)
                <h2 class="font-bold text-[var(--ink)] mb-3">Diğer uygun tarifeler</h2>
                <div class="space-y-3">
                    @foreach($tariffs->slice(1) as $t)
                        <div class="card p-4 flex items-center gap-3">
                            <div class="flex-1 min-w-0">
                                <div class="font-semibold truncate">{{ $t->name }}</div>
                                <div class="text-sm text-[var(--muted)]">{{ $t->operator->name }}</div>
                                <div class="flex flex-wrap gap-x-3 gap-y-1 mt-1.5 text-sm text-[var(--muted)]">
                                    <span>📶 {{ $t->is_unlimited_data ? 'Sınırsız' : $fmt($t->internet_gb).' GB' }}</span>
                                    @if($t->is_unlimited_voice || $t->voice_minutes)
                                        <span>📞 {{ $t->is_unlimited_voice ? 'Sınırsız' : number_format($t->voice_minutes, 0, ',', '.').' dk' }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-extrabold">{{ $fmt($t->effective_price) }} ₺</div>
                                <a href="{{ route('tariff.go', $t) }}" target="_blank" rel="noopener"
                                   class="inline-block mt-1.5 text-xs font-bold px-3 py-1.5 rounded-xl"
                                   style="background:rgba(108,75,246,.1); color:var(--brand);">
                                    {{ $ctaLabel }} →
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Gevşetme notu --}}
            @if(!empty($relaxed))
                <p class="mt-6 text-xs text-[var(--muted)] text-center">
                    Yeterli sonuç için şu tercihlerini biraz esnettik: {{ implode(', ', $relaxed) }}.
                </p>
            @endif
        @endif
    </main>

    @include('mobile.partials.bottom-nav', ['active' => 'ozel'])
</div>
@endsection
