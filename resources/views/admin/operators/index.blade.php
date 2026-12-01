@extends('admin.layouts.app')

@section('title', 'Operatörler')
@section('heading', 'Operatörler')

@section('content')
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-500 text-left">
                <tr>
                    <th class="px-5 py-2.5">Operatör</th>
                    <th class="px-5 py-2.5">Tür</th>
                    <th class="px-5 py-2.5 text-right">Tarife</th>
                    <th class="px-5 py-2.5 text-right">Yayında</th>
                    <th class="px-5 py-2.5">Affiliate</th>
                    <th class="px-5 py-2.5 text-center">Durum</th>
                    <th class="px-5 py-2.5 text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($operators as $operator)
                    <tr class="border-t border-slate-100 hover:bg-slate-50">
                        <td class="px-5 py-3">
                            <div class="font-medium">{{ $operator->name }}</div>
                            <div class="text-xs text-slate-400 font-mono">{{ $operator->slug }}</div>
                        </td>
                        <td class="px-5 py-3 uppercase text-slate-500">{{ $operator->type }}</td>
                        <td class="px-5 py-3 text-right">{{ $operator->tariffs_count }}</td>
                        <td class="px-5 py-3 text-right">{{ $operator->published_count }}</td>
                        <td class="px-5 py-3">
                            @if ($operator->affiliate_base_url)
                                <span class="text-xs text-emerald-600">✓ tanımlı</span>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-center">
                            @if ($operator->is_active)
                                <span class="text-xs px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">Aktif</span>
                            @else
                                <span class="text-xs px-2 py-0.5 rounded-full bg-slate-200 text-slate-600">Pasif</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            <form method="POST" action="{{ route('admin.operators.toggle', $operator) }}" class="inline">
                                @csrf
                                <button class="text-xs px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200">
                                    {{ $operator->is_active ? 'Pasifleştir' : 'Aktifleştir' }}
                                </button>
                            </form>
                            <a href="{{ route('admin.operators.edit', $operator) }}"
                               class="text-xs px-2.5 py-1 rounded-lg bg-indigo-600 text-white hover:bg-indigo-500">Düzenle</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
