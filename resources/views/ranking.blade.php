@extends('layouts.app')

@section('title', $meta['title'])
@section('meta_description', $meta['description'] ?? '')

@section('content')
    <a href="{{ route('home') }}" class="text-sm text-slate-400 hover:text-indigo-600">← Ana sayfa</a>

    <header class="mt-3 mb-6">
        <h1 class="text-3xl font-extrabold text-slate-900">{{ $meta['title'] }}</h1>
        @if(!empty($meta['description']))
            <p class="mt-2 text-slate-500">{{ $meta['description'] }}</p>
        @endif
    </header>

    <div class="space-y-3">
        @forelse($tariffs as $i => $tariff)
            @include('partials.tariff-card', ['tariff' => $tariff, 'rank' => $i + 1])
        @empty
            <p class="text-slate-400">Bu listede henüz tarife yok.</p>
        @endforelse
    </div>
@endsection
