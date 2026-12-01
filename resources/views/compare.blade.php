@extends('layouts.app')

@section('title', 'Tarife Karşılaştırma')

@section('content')
    <h1 class="text-2xl font-extrabold text-slate-900 mb-1">Tarife Karşılaştırma</h1>
    <p class="text-slate-500 mb-6">Seçtiğin tarifeleri yan yana incele. En iyi değerler <span class="text-emerald-600 font-semibold">yeşil</span> işaretli.</p>

    @if($tariffs->isEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500">
            Henüz tarife seçmedin.
            <a href="{{ route('tariffs.index') }}" class="text-indigo-600 font-semibold">Tarifelere göz at</a>
            ve karşılaştırmak istediklerini işaretle.
        </div>
    @else
        <div class="overflow-x-auto bg-white rounded-xl border border-slate-200">
            <table class="w-full text-sm">
                <thead>
                    <tr>
                        <th class="text-left p-3 text-xs font-semibold text-slate-400 w-32 align-bottom">Özellik</th>
                        @foreach($tariffs as $t)
                            <th class="p-3 align-bottom border-l border-slate-100 min-w-[160px]">
                                <div class="text-xs text-slate-400">{{ $t->operator->name }}</div>
                                <div class="font-bold text-slate-900">{{ $t->name }}</div>
                                <a href="{{ route('tariff.go', $t) }}" target="_blank"
                                   class="inline-block mt-2 text-xs font-semibold bg-indigo-600 text-white px-3 py-1.5 rounded-lg hover:bg-indigo-700">
                                    Tarifeye Git →
                                </a>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        @php
                            // Bu satırda en iyi değere sahip tarifeleri bul (best: min/max)
                            $values = $tariffs->map(fn ($t) => $row['value']($t));
                            $bestKeys = [];
                            if ($row['best'] && $values->filter(fn ($v) => $v !== null && $v !== false)->isNotEmpty()) {
                                $cmp = $values->map(fn ($v) => is_numeric($v) || $v === INF ? $v : null)->filter(fn ($v) => $v !== null);
                                if ($cmp->isNotEmpty()) {
                                    $target = $row['best'] === 'min' ? $cmp->min() : $cmp->max();
                                    foreach ($values as $i => $v) {
                                        if ((is_numeric($v) || $v === INF) && $v == $target) $bestKeys[] = $i;
                                    }
                                }
                            }
                        @endphp
                        <tr class="border-t border-slate-100">
                            <td class="p-3 text-xs font-semibold text-slate-400">{{ $row['label'] }}</td>
                            @foreach($tariffs as $i => $t)
                                <td class="p-3 border-l border-slate-100 {{ in_array($i, $bestKeys) ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-700' }}">
                                    {{ $row['display']($t) }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            <a href="{{ route('tariffs.index') }}" class="text-sm text-indigo-600 font-semibold">← Başka tarifeler ekle</a>
        </div>
    @endif
@endsection
