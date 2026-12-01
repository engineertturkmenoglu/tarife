@extends('mobile.layout')

@section('title', 'Favorilerim')

@section('content')
<div class="flex flex-col min-h-screen">

    <header class="safe-t px-5 pb-3 flex items-center justify-between">
        <span class="logo"><span class="mark">≈</span><span class="grad-text">tarife</span></span>
    </header>

    <main class="flex-1 px-5 pb-28">
        <h1 class="text-[1.7rem] font-extrabold leading-tight tracking-tight mb-1 pop">Favorilerim</h1>
        <p class="text-[var(--muted)] mb-5">Kaydettiğin tarifeler.</p>

        @if($tariffs->isEmpty())
            <div class="text-center py-16 pop">
                <div class="text-5xl mb-4">🤍</div>
                <h2 class="text-lg font-extrabold mb-2">Henüz favorin yok</h2>
                <p class="text-[var(--muted)] mb-6">Beğendiğin tarifeyi kalbe dokunarak kaydet.</p>
                <a href="{{ route('mobile.tariffs') }}" class="btn btn-grad inline-block px-8 w-auto">Tarifelere göz at</a>
            </div>
        @else
            <div id="tariffList">
                @include('mobile.partials.tariff-items', ['tariffs' => $tariffs, 'favIds' => $favIds])
            </div>
        @endif
    </main>

    @include('mobile.partials.bottom-nav', ['active' => 'favoriler'])
</div>
@endsection
