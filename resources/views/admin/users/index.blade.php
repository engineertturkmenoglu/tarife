@extends('admin.layouts.app')

@section('title', 'Kullanıcılar')
@section('heading', 'Kullanıcılar')

@section('content')
    {{-- İstatistik kartları --}}
    <div class="grid grid-cols-3 gap-4 mb-6">
        @php
            $cards = [
                ['Toplam Kullanıcı', $stats['total'], 'kayıtlı hesap'],
                ['Yönetici', $stats['admins'], 'admin yetkili'],
                ['Profili Olan', $stats['with_profile'], 'onboarding tamamladı'],
            ];
        @endphp
        @foreach ($cards as [$label, $value, $sub])
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <div class="text-sm text-slate-500">{{ $label }}</div>
                <div class="text-3xl font-bold mt-1">{{ $value }}</div>
                <div class="text-xs text-slate-400 mt-1">{{ $sub }}</div>
            </div>
        @endforeach
    </div>

    {{-- Arama / filtre --}}
    <form method="GET" class="flex items-center gap-2 mb-4">
        <input type="text" name="q" value="{{ $search }}" placeholder="İsim veya e-posta ara…"
               class="flex-1 max-w-xs rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500">
        @if (request('filter') === 'admin')
            <input type="hidden" name="filter" value="admin">
        @endif
        <button class="text-sm px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-500">Ara</button>
        @if ($search !== '' || request('filter'))
            <a href="{{ route('admin.users.index') }}" class="text-sm px-3 py-2 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200">Temizle</a>
        @endif
        <a href="{{ route('admin.users.index', ['filter' => request('filter') === 'admin' ? null : 'admin', 'q' => $search ?: null]) }}"
           class="ml-auto text-sm px-3 py-2 rounded-lg {{ request('filter') === 'admin' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
            Yalnızca yöneticiler
        </a>
    </form>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-500 text-left">
                <tr>
                    <th class="px-5 py-2.5">Kullanıcı</th>
                    <th class="px-5 py-2.5">E-posta</th>
                    <th class="px-5 py-2.5 text-center">Profil</th>
                    <th class="px-5 py-2.5 text-right">Favori</th>
                    <th class="px-5 py-2.5 text-center">Yetki</th>
                    <th class="px-5 py-2.5">Kayıt</th>
                    <th class="px-5 py-2.5 text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr class="border-t border-slate-100 hover:bg-slate-50">
                        <td class="px-5 py-3">
                            <a href="{{ route('admin.users.show', $user) }}" class="font-medium text-indigo-600 hover:underline">{{ $user->name }}</a>
                            <div class="text-xs text-slate-400 font-mono">#{{ $user->id }}</div>
                        </td>
                        <td class="px-5 py-3 text-slate-600">
                            {{ $user->email }}
                            @if ($user->email_verified_at)
                                <span class="ml-1 text-emerald-500" title="Doğrulanmış">✓</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-center">
                            @if ($user->profile?->completed_at)
                                <span class="text-xs px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">Tamamlandı</span>
                            @elseif ($user->profile)
                                <span class="text-xs px-2 py-0.5 rounded-full bg-amber-100 text-amber-700">Eksik</span>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right">{{ $user->favorites_count }}</td>
                        <td class="px-5 py-3 text-center">
                            @if ($user->is_admin)
                                <span class="text-xs px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700">Yönetici</span>
                            @else
                                <span class="text-xs px-2 py-0.5 rounded-full bg-slate-200 text-slate-600">Kullanıcı</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-slate-500 whitespace-nowrap">{{ $user->created_at?->format('d.m.Y') }}</td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            @if (! $user->is(auth()->user()))
                                <form method="POST" action="{{ route('admin.users.toggle-admin', $user) }}" class="inline">
                                    @csrf
                                    <button class="text-xs px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200">
                                        {{ $user->is_admin ? 'Yetkiyi al' : 'Yönetici yap' }}
                                    </button>
                                </form>
                            @endif
                            <a href="{{ route('admin.users.show', $user) }}"
                               class="text-xs px-2.5 py-1 rounded-lg bg-indigo-600 text-white hover:bg-indigo-500">Detay</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-400">Kullanıcı bulunamadı.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
        <div class="mt-4">
            {{ $users->links() }}
        </div>
    @endif
@endsection
