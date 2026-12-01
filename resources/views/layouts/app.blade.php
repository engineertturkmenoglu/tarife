<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Tarife Karşılaştırma') — En Uygun Mobil Tarifeler</title>
    <meta name="description" content="@yield('meta_description', 'Türkiye\'deki tüm mobil tarifeleri karşılaştır, sana en uygun olanı bul.')">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    <header class="bg-white border-b border-slate-200 sticky top-0 z-10">
        <div class="max-w-5xl mx-auto px-4 py-4 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-bold text-xl text-indigo-600">
                <span class="text-2xl">📱</span> Tarife<span class="text-slate-400 font-normal">.kıyasla</span>
            </a>
            <nav class="hidden sm:flex gap-5 text-sm text-slate-600">
                <a href="{{ route('home') }}" class="hover:text-indigo-600">Ana Sayfa</a>
                <a href="{{ route('tariffs.index') }}" class="hover:text-indigo-600">Tüm Tarifeler</a>
                <a href="{{ route('ranking', 'en-ucuz') }}" class="hover:text-indigo-600">En Ucuz</a>
                <a href="{{ route('ranking', 'en-cok-internet') }}" class="hover:text-indigo-600">En Çok İnternet</a>
            </nav>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 py-8">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 mt-16 py-8 text-center text-sm text-slate-400">
        Tarife.kıyasla — Türkiye mobil tarife karşılaştırma platformu · Demo
    </footer>

    {{-- Karşılaştırma çubuğu: kartlardaki "Karşılaştır" kutucukları seçilince belirir --}}
    <div id="compare-bar"
         class="fixed bottom-0 inset-x-0 bg-slate-900 text-white translate-y-full transition-transform duration-200 z-20">
        <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between gap-4">
            <span id="compare-count" class="text-sm">0 tarife seçildi</span>
            <div class="flex items-center gap-3">
                <button id="compare-clear" type="button" class="text-xs text-slate-300 hover:text-white">Temizle</button>
                <a id="compare-go" href="#"
                   class="text-sm font-semibold bg-indigo-500 px-4 py-2 rounded-lg hover:bg-indigo-400">
                    Karşılaştır →
                </a>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const MAX = 4;
            const bar = document.getElementById('compare-bar');
            const countEl = document.getElementById('compare-count');
            const goEl = document.getElementById('compare-go');
            const selected = new Map(); // id -> name

            function refresh() {
                countEl.textContent = selected.size + ' tarife seçildi' +
                    (selected.size >= MAX ? ' (en fazla ' + MAX + ')' : '');
                goEl.href = '{{ route('compare') }}?ids=' + Array.from(selected.keys()).join(',');
                bar.style.transform = selected.size ? 'translateY(0)' : 'translateY(100%)';
            }

            document.addEventListener('change', function (e) {
                const box = e.target.closest('.compare-check');
                if (!box) return;
                if (box.checked) {
                    if (selected.size >= MAX) { box.checked = false; return; }
                    selected.set(box.value, box.dataset.name);
                } else {
                    selected.delete(box.value);
                }
                refresh();
            });

            document.getElementById('compare-clear').addEventListener('click', function () {
                selected.clear();
                document.querySelectorAll('.compare-check:checked').forEach(b => b.checked = false);
                refresh();
            });
        })();
    </script>
</body>
</html>
