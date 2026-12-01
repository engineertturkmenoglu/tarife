<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Yönetim') — Tarife Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 antialiased min-h-screen">
    <div class="flex min-h-screen">
        {{-- Kenar menü --}}
        <aside class="w-60 bg-slate-900 text-slate-300 flex flex-col shrink-0">
            <div class="px-5 py-5 border-b border-slate-800">
                <a href="{{ route('admin.dashboard') }}" class="font-bold text-lg text-white flex items-center gap-2">
                    <span>📱</span> Tarife <span class="text-indigo-400 font-normal text-sm">admin</span>
                </a>
            </div>
            @php
                $nav = [
                    ['admin.dashboard', 'admin.dashboard', 'Panel', '📊'],
                    ['admin.tariffs.index', 'admin.tariffs.*', 'Tarifeler', '📋'],
                    ['admin.operators.index', 'admin.operators.*', 'Operatörler', '🏢'],
                    ['admin.users.index', 'admin.users.*', 'Kullanıcılar', '👤'],
                ];
            @endphp
            <nav class="flex-1 px-3 py-4 space-y-1 text-sm overflow-y-auto">
                @foreach ($nav as [$route, $pattern, $label, $icon])
                    <a href="{{ route($route) }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition
                              {{ request()->routeIs($pattern) ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                        <span>{{ $icon }}</span> {{ $label }}
                    </a>
                @endforeach

                {{-- Operatörler ve tarife türü kısayolları --}}
                <div class="pt-4 mt-3 border-t border-slate-800">
                    <div class="px-3 pb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Operatörler</div>
                    @foreach ($sidebarOperators as $op)
                        @php
                            $isCurrentOp = (int) request('operator') === $op->id && request()->routeIs('admin.tariffs.index');
                        @endphp
                        <div class="mb-1">
                            <div class="flex items-center gap-2 px-3 py-1.5 text-slate-300 font-medium">
                                <span>🏢</span> {{ $op->name }}
                            </div>
                            <div class="ml-6 space-y-0.5">
                                @foreach (['faturali' => 'Faturalı', 'faturasiz' => 'Faturasız'] as $typeVal => $typeLabel)
                                    <a href="{{ route('admin.tariffs.index', ['operator' => $op->id, 'type' => $typeVal]) }}"
                                       class="block px-3 py-1.5 rounded-lg text-xs transition
                                              {{ $isCurrentOp && request('type') === $typeVal ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        {{ $typeLabel }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </nav>
            <div class="px-3 py-4 border-t border-slate-800 text-sm">
                <div class="px-3 mb-2 text-slate-400 truncate">{{ auth()->user()?->name }}</div>
                <a href="{{ route('home') }}" target="_blank"
                   class="block px-3 py-2 rounded-lg hover:bg-slate-800 hover:text-white">↗ Siteyi gör</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full text-left px-3 py-2 rounded-lg hover:bg-slate-800 hover:text-white">
                        ⎋ Çıkış
                    </button>
                </form>
            </div>
        </aside>

        {{-- İçerik --}}
        <main class="flex-1 min-w-0">
            <header class="bg-white border-b border-slate-200 px-8 py-4">
                <h1 class="text-xl font-semibold">@yield('heading', 'Yönetim Paneli')</h1>
            </header>

            <div class="p-8">
                @if (session('status'))
                    <div class="mb-6 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm">
                        {{ session('status') }}
                        @if (session('scrape_output'))
                            <pre class="mt-2 text-xs bg-emerald-100/60 rounded p-2 overflow-x-auto whitespace-pre-wrap">{{ session('scrape_output') }}</pre>
                        @endif
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-6 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
                        <ul class="list-disc list-inside">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
