@php
    /** @var \App\Models\Tariff $tariff */
    $price = $tariff->priceDisplay();
    $fmtTl = fn ($v) => number_format((float) $v, 2, ',', '.');
@endphp
<div class="bg-white rounded-xl border border-slate-200 p-4 flex items-center gap-4 hover:shadow-md transition">
    @if(isset($rank))
        <div class="shrink-0 w-8 h-8 rounded-full bg-indigo-50 text-indigo-600 font-bold flex items-center justify-center text-sm">
            {{ $rank }}
        </div>
    @endif

    <div class="flex-1 min-w-0">
        <div class="flex items-center gap-2">
            <a href="{{ route('tariffs.show', $tariff) }}"
               class="font-semibold text-slate-900 truncate hover:text-indigo-600">{{ $tariff->name }}</a>
            @if($tariff->has_5g)
                <span class="text-[10px] font-bold bg-violet-100 text-violet-700 px-1.5 py-0.5 rounded">5G</span>
            @endif
            @unless($tariff->has_commitment)
                <span class="text-[10px] font-bold bg-emerald-100 text-emerald-700 px-1.5 py-0.5 rounded">TAAHHÜTSÜZ</span>
            @endunless
        </div>
        <a href="{{ route('operators.show', $tariff->operator) }}"
           class="text-sm text-slate-500 hover:text-indigo-600">{{ $tariff->operator->name }}</a>

        <div class="mt-1">
            <a href="{{ route('tariffs.show', $tariff) }}" class="text-xs text-indigo-600 hover:underline">Detayları gör →</a>
        </div>

        <div class="flex flex-wrap gap-x-4 gap-y-1 mt-2 text-sm text-slate-600">
            <span>📶 <b>{{ $tariff->is_unlimited_data ? 'Sınırsız' : rtrim(rtrim($tariff->internet_gb, '0'), '.').' GB' }}</b></span>
            @if($tariff->is_unlimited_voice || $tariff->voice_minutes)
                <span>📞 {{ $tariff->is_unlimited_voice ? 'Sınırsız' : number_format($tariff->voice_minutes).' dk' }}</span>
            @endif
            @if($tariff->price_per_gb)
                <span class="text-slate-400">≈ {{ number_format($tariff->price_per_gb, 2, ',', '.') }} ₺/GB</span>
            @endif
        </div>

        <label class="inline-flex items-center gap-1.5 mt-2 text-xs text-slate-500 cursor-pointer select-none">
            <input type="checkbox" class="compare-check rounded" value="{{ $tariff->id }}"
                   data-name="{{ $tariff->name }}">
            Karşılaştır
        </label>
    </div>

    <div class="shrink-0 text-right">
        @if($price['mode'] === 'dual')
            <div class="text-xl font-bold text-indigo-600">{{ $fmtTl($price['primary']) }} ₺</div>
            <div class="text-[11px] text-amber-600">taahhütlü{{ $price['months'] ? ' · '.$price['months'].' ay' : '' }}</div>
            <div class="text-[11px] text-slate-400">Taahhütsüz {{ $fmtTl($price['no_commitment']) }} ₺</div>
        @elseif($price['mode'] === 'campaign')
            <div class="text-xs text-slate-400 line-through">{{ $fmtTl($price['strike']) }} ₺</div>
            <div class="text-xl font-bold text-indigo-600">{{ $fmtTl($price['primary']) }} ₺</div>
            <div class="text-[11px] text-amber-600">ilk {{ $price['months'] }} ay</div>
        @else
            <div class="text-xl font-bold text-slate-900">{{ $fmtTl($price['primary']) }} ₺</div>
            <div class="text-[11px] text-slate-400">/ ay</div>
        @endif
        <a href="{{ route('tariff.go', $tariff) }}" target="_blank"
           class="inline-block mt-2 text-xs font-semibold bg-indigo-600 text-white px-3 py-1.5 rounded-lg hover:bg-indigo-700">
            Tarifeye Git →
        </a>
    </div>
</div>
