@extends('mobile.layout')

@section('title', 'Profilim')

@section('content')
<div class="flex flex-col min-h-screen">

    <header class="safe-t px-5 pb-3 flex items-center justify-between">
        <span class="logo"><span class="mark">≈</span><span class="grad-text">tarife</span></span>
        @if($profile)
            <a href="{{ route('mobile.results') }}{{ $query ? '?'.$query : '' }}"
               class="pill" style="background:rgba(108,75,246,.1); color:var(--brand); border-color:transparent;">Sonuçlar →</a>
        @endif
    </header>

    <main class="flex-1 px-5 pb-28">

        @if($profile)
            <h1 class="text-[1.7rem] font-extrabold leading-tight tracking-tight mb-1 pop">Profilin</h1>
            <p class="text-[var(--muted)] mb-5">Tarifeleri bu tercihlere göre sıralıyoruz.</p>

            <div class="pop card overflow-hidden">
                @foreach($rows as $i => $row)
                    <div class="flex items-center gap-3 p-4 {{ $i > 0 ? 'border-t border-[var(--line)]' : '' }}">
                        <span class="ic">{{ $row['icon'] }}</span>
                        <span class="text-sm text-[var(--muted)] flex-1">{{ $row['label'] }}</span>
                        <span class="font-bold text-right">{{ $row['value'] }}</span>
                    </div>
                @endforeach
            </div>

            <p class="text-xs text-[var(--muted)] text-center mt-5">Profilin hesabına kayıtlı.</p>

            <div class="mt-5 space-y-2">
                <a href="{{ route('mobile.onboarding') }}" class="btn btn-grad">Profili güncelle</a>
                <form method="POST" action="{{ route('mobile.logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-ghost text-sm">Çıkış yap</button>
                </form>
            </div>
        @else
            <div class="text-center py-16 pop">
                <div class="text-5xl mb-4">🧭</div>
                <h1 class="text-xl font-extrabold mb-2">Henüz profilin yok</h1>
                <p class="text-[var(--muted)] mb-6">Birkaç soruyla sana en uygun tarifeyi bulalım.</p>
                <a href="{{ route('mobile.onboarding') }}" class="btn btn-grad inline-block px-8 w-auto">Profil oluştur</a>

                <form method="POST" action="{{ route('mobile.logout') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="btn btn-ghost text-sm">Çıkış yap</button>
                </form>
            </div>
        @endif
    </main>

    @include('mobile.partials.bottom-nav', ['active' => 'profil'])
</div>
@endsection
