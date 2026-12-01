@extends('admin.layouts.app')

@section('title', $user->name)
@section('heading', 'Kullanıcı Detayı')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.users.index') }}" class="text-sm text-indigo-600 hover:underline">← Kullanıcılar</a>
    </div>

    {{-- Üst kart: kimlik + işlemler --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
        <div class="flex items-start justify-between flex-wrap gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-xl font-bold">
                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-xl font-semibold">{{ $user->name }}</h2>
                        @if ($user->is_admin)
                            <span class="text-xs px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700">Yönetici</span>
                        @else
                            <span class="text-xs px-2 py-0.5 rounded-full bg-slate-200 text-slate-600">Kullanıcı</span>
                        @endif
                    </div>
                    <div class="text-sm text-slate-500 mt-0.5">
                        {{ $user->email }}
                        @if ($user->email_verified_at)
                            <span class="text-emerald-500" title="Doğrulanmış">✓ doğrulanmış</span>
                        @else
                            <span class="text-amber-500">• doğrulanmamış</span>
                        @endif
                    </div>
                    <div class="text-xs text-slate-400 font-mono mt-1">#{{ $user->id }} · Kayıt: {{ $user->created_at?->format('d.m.Y H:i') }}</div>
                </div>
            </div>

            @if (! $user->is(auth()->user()))
                <form method="POST" action="{{ route('admin.users.toggle-admin', $user) }}">
                    @csrf
                    <button class="text-sm px-4 py-2 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200">
                        {{ $user->is_admin ? 'Yönetici yetkisini al' : 'Yönetici yap' }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        {{-- Onboarding profili --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-200">
                <h3 class="font-semibold">Onboarding Profili</h3>
            </div>
            @if ($user->profile)
                @php
                    $p = $user->profile;
                    $rows = [
                        ['Amaç', $p->intent],
                        ['Mevcut operatör', $p->current_operator],
                        ['Mevcut ödeme', $p->current_payment !== null ? number_format((float) $p->current_payment, 0).' ₺' : null],
                        ['Geçiş nedeni', $p->switch_reason],
                        ['Hat sahibi', $p->line_for],
                        ['Tür', $p->type],
                        ['Bütçe (maks.)', $p->budget_max !== null ? number_format((float) $p->budget_max, 0).' ₺' : null],
                        ['Tamamlandı', $p->completed_at?->format('d.m.Y H:i')],
                    ];
                @endphp
                <dl class="divide-y divide-slate-100">
                    @foreach ($rows as [$label, $value])
                        <div class="px-5 py-2.5 flex justify-between gap-4 text-sm">
                            <dt class="text-slate-500">{{ $label }}</dt>
                            <dd class="font-medium text-right">{{ $value ?? '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
                @if (! empty($p->usage_data))
                    <div class="px-5 py-3 border-t border-slate-100">
                        <div class="text-xs text-slate-500 mb-1">Kullanım verisi</div>
                        <pre class="text-xs bg-slate-50 rounded-lg p-3 overflow-x-auto whitespace-pre-wrap">{{ json_encode($p->usage_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                    </div>
                @endif
                @if (! empty($p->flags))
                    <div class="px-5 py-3 border-t border-slate-100 flex flex-wrap gap-1.5">
                        @foreach ($p->flags as $flag)
                            <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">{{ $flag }}</span>
                        @endforeach
                    </div>
                @endif
            @else
                <div class="px-5 py-10 text-center text-sm text-slate-400">Bu kullanıcı onboarding tamamlamadı.</div>
            @endif
        </div>

        {{-- Favori tarifeler --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-semibold">Favori Tarifeler</h3>
                <span class="text-xs text-slate-400">{{ $user->favorites->count() }} adet</span>
            </div>
            @forelse ($user->favorites as $tariff)
                <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-medium truncate">{{ $tariff->name }}</div>
                        <div class="text-xs text-slate-400">{{ $tariff->operator?->name }} · {{ number_format((float) $tariff->effective_price, 2) }} ₺</div>
                    </div>
                    <a href="{{ route('admin.tariffs.edit', $tariff) }}" class="text-xs text-indigo-600 hover:underline whitespace-nowrap">Düzenle →</a>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-slate-400">Henüz favori tarife yok.</div>
            @endforelse
        </div>
    </div>
@endsection
