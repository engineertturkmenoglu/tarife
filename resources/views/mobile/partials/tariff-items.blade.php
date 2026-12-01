@php
    /** @var \Illuminate\Support\Collection|\App\Models\Tariff[] $tariffs */
    $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    $favIds = $favIds ?? [];
    $heartPath = 'M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z';
@endphp

@foreach($tariffs as $t)
    <div class="card p-4 flex items-center gap-3 mb-3">
        <div class="flex-1 min-w-0">
            <div class="font-semibold truncate">{{ $t->name }}</div>
            <div class="text-sm text-[var(--muted)]">{{ $t->operator->name }}</div>
            <div class="flex flex-wrap gap-x-3 gap-y-1 mt-1.5 text-sm text-[var(--muted)]">
                <span>📶 {{ $t->is_unlimited_data ? 'Sınırsız' : $fmt($t->internet_gb).' GB' }}</span>
                @if($t->is_unlimited_voice || $t->voice_minutes)
                    <span>📞 {{ $t->is_unlimited_voice ? 'Sınırsız' : number_format($t->voice_minutes, 0, ',', '.').' dk' }}</span>
                @endif
                @if($t->has_5g)<span class="text-[var(--brand)] font-semibold">5G</span>@endif
            </div>
        </div>

        <div class="text-right shrink-0">
            @php $tp = $t->priceDisplay(); @endphp
            @if($tp['mode'] === 'dual')
                <div class="font-extrabold grad-text">{{ $fmt($tp['primary']) }} ₺</div>
                <div class="text-[11px] text-[var(--muted)]">taahhütlü</div>
                <div class="text-[11px] text-slate-400">Taahhütsüz {{ $fmt($tp['no_commitment']) }} ₺</div>
            @elseif($tp['mode'] === 'campaign')
                <div class="text-xs text-slate-400 line-through">{{ $fmt($tp['strike']) }} ₺</div>
                <div class="font-extrabold grad-text">{{ $fmt($tp['primary']) }} ₺</div>
            @else
                <div class="font-extrabold">{{ $fmt($tp['primary']) }} ₺</div>
            @endif
            <a href="{{ route('mobile.tariffs.show', $t) }}"
               class="inline-block mt-1.5 text-xs font-bold px-3 py-1.5 rounded-xl"
               style="background:rgba(108,75,246,.1); color:var(--brand);">Detay →</a>
        </div>

        {{-- Favori (kalp) --}}
        @auth
            <button type="button" class="fav-btn shrink-0 w-9 h-9"
                    data-fav-toggle data-fav-url="{{ route('mobile.favorites.toggle', $t) }}"
                    data-faved="{{ in_array($t->id, $favIds) ? '1' : '0' }}" aria-label="Favori">
                <svg width="22" height="22" viewBox="0 0 24 24" stroke-width="1.7"><path d="{{ $heartPath }}"/></svg>
            </button>
        @else
            <a href="{{ route('mobile.login', ['return' => '/mobil/tarifeler']) }}" class="fav-btn shrink-0 w-9 h-9" aria-label="Favori">
                <svg width="22" height="22" viewBox="0 0 24 24" stroke-width="1.7"><path d="{{ $heartPath }}"/></svg>
            </a>
        @endauth
    </div>
@endforeach
