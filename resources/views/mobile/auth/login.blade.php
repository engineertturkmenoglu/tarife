@extends('mobile.layout')

@section('title', 'Giriş yap')

@section('content')
<div class="flex flex-col min-h-screen px-5">
    <header class="safe-t pb-3 flex items-center">
        <a href="{{ url()->previous() }}" class="text-[var(--muted)] text-sm">‹ Geri</a>
        <span class="logo mx-auto"><span class="mark">≈</span><span class="grad-text">tarife</span></span>
        <span class="w-10"></span>
    </header>

    <main class="flex-1 pt-6">
        <h1 class="text-[1.7rem] font-extrabold tracking-tight mb-1 pop">Giriş yap</h1>
        <p class="text-[var(--muted)] mb-6">Sana özel sonuçlarına ve profiline eriş.</p>

        @if($errors->any())
            <div class="mb-4 rounded-2xl p-3 text-sm" style="background:#fff1f2; border:1px solid #fecdd3; color:#be123c;">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('mobile.login.attempt') }}" class="space-y-3">
            @csrf
            <input type="hidden" name="return" value="{{ $return }}">
            <input type="email" name="email" value="{{ old('email') }}" placeholder="E-posta" required autocomplete="email" class="field">
            <input type="password" name="password" placeholder="Parola" required autocomplete="current-password" class="field">
            <button type="submit" class="btn btn-grad">Giriş yap</button>
        </form>

        <p class="text-center text-sm text-[var(--muted)] mt-5">
            Hesabın yok mu?
            <a href="{{ route('mobile.register.show', ['return' => $return]) }}" class="grad-text font-semibold">Hesap oluştur</a>
        </p>
    </main>
</div>
@endsection
