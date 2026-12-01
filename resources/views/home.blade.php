@extends('layouts.app')

@section('content')
    <section class="text-center py-8 mb-6">
        <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900">
            Sana en uygun mobil tarifeyi bul
        </h1>
        <p class="mt-3 text-slate-500 max-w-xl mx-auto">
            Türkiye'deki operatörlerin tarifelerini tek yerde karşılaştır.
            Fiyat, internet ve özelliklere göre <b>en iyileri</b> aşağıda.
        </p>
    </section>

    <div class="space-y-10">
        @foreach($rankings as $r)
            <section>
                <div class="flex items-end justify-between mb-3">
                    <div>
                        <h2 class="text-xl font-bold text-slate-900">{{ $r['title'] }}</h2>
                        @if($r['description'])
                            <p class="text-sm text-slate-500">{{ $r['description'] }}</p>
                        @endif
                    </div>
                    <a href="{{ route('ranking', $r['key']) }}"
                       class="text-sm font-semibold text-indigo-600 hover:text-indigo-700 whitespace-nowrap">
                        Tümünü gör →
                    </a>
                </div>

                <div class="space-y-3">
                    @foreach($r['tariffs'] as $i => $tariff)
                        @include('partials.tariff-card', ['tariff' => $tariff, 'rank' => $i + 1])
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@endsection
