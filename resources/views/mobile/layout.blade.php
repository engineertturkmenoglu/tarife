<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    {{-- Webview: kullanıcı zoom'u kapalı, app gibi davranır --}}
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#15122e">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sana en uygun tarife')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* ---- Tarife mobil tasarım dili ---- */
        :root{
            --ink:#15122e; --muted:#6f6a93;
            --brand:#6c4bf6; --brand2:#a23bf6; --mint:#0fcfa0; --mint-ink:#06795e;
            --paper:#f3f1fb; --surface:#ffffff; --line:#e8e4fa;
        }
        *{ -webkit-tap-highlight-color: transparent; }
        html, body { overscroll-behavior: none; }
        body{ background:var(--paper); color:var(--ink); }

        /* Markalı arka plan ışıması */
        .aura::before{
            content:""; position:fixed; inset:0; z-index:-1; pointer-events:none;
            background:
                radial-gradient(55% 38% at 100% -2%, rgba(108,75,246,.20), transparent 60%),
                radial-gradient(48% 34% at -5% 102%, rgba(15,207,160,.16), transparent 60%);
        }

        /* iOS güvenli alan */
        .safe-b { padding-bottom: max(1rem, env(safe-area-inset-bottom)); }
        .safe-t { padding-top: max(0.85rem, env(safe-area-inset-top)); }

        /* Logo / wordmark */
        .logo{ display:inline-flex; align-items:center; gap:.5rem; font-weight:800; letter-spacing:-.03em; font-size:1.15rem; }
        .logo .mark{ width:1.6rem; height:1.6rem; border-radius:.55rem; display:grid; place-items:center;
            background:linear-gradient(135deg,var(--brand),var(--brand2)); color:#fff; font-size:.85rem;
            box-shadow:0 6px 16px -6px rgba(108,75,246,.8); }
        .grad-text{ background:linear-gradient(135deg,var(--brand),var(--brand2));
            -webkit-background-clip:text; background-clip:text; color:transparent; }

        /* Yüzeyler */
        .card{ background:var(--surface); border:1px solid var(--line); border-radius:24px;
            box-shadow:0 18px 40px -26px rgba(74,52,160,.55); }

        /* Seçenek kartı (wizard) */
        .opt{ width:100%; text-align:left; display:flex; align-items:center; gap:.85rem;
            padding:1.05rem; border-radius:20px; background:var(--surface);
            border:1.5px solid var(--line); transition:transform .12s ease, border-color .15s, box-shadow .15s; }
        .opt:active{ transform:scale(.985); }
        .opt.is-active{ border-color:transparent;
            background:linear-gradient(135deg, rgba(108,75,246,.10), rgba(162,59,246,.08));
            box-shadow:0 0 0 2px var(--brand), 0 18px 34px -18px rgba(108,75,246,.65); }
        .opt .ic{ width:2.6rem; height:2.6rem; border-radius:14px; display:grid; place-items:center;
            font-size:1.35rem; background:var(--paper); border:1px solid var(--line); flex:none; }
        .opt.is-active .ic{ background:#fff; border-color:transparent; box-shadow:0 6px 16px -8px rgba(108,75,246,.5); }
        .opt .chk{ width:1.5rem; height:1.5rem; border-radius:8px; flex:none; display:grid; place-items:center;
            border:2px solid var(--line); color:#fff; font-size:.8rem; }
        .opt.is-active .chk{ background:linear-gradient(135deg,var(--brand),var(--brand2)); border-color:transparent; }
        .opt .arr{ color:#cfc8f2; font-size:1.3rem; flex:none; }
        .opt.is-active .arr{ color:var(--brand); }

        /* Butonlar */
        .btn{ display:block; width:100%; text-align:center; padding:1.05rem; border-radius:18px;
            font-weight:700; transition:transform .12s ease, filter .15s; }
        .btn:active{ transform:scale(.99); }
        .btn-grad{ color:#fff; background:linear-gradient(135deg,var(--brand),var(--brand2));
            box-shadow:0 16px 32px -14px rgba(108,75,246,.75); }
        .btn-grad:active{ filter:brightness(1.05); }
        .btn-ghost{ color:var(--muted); }

        /* Form alanları */
        .field{ width:100%; padding:1.05rem; border-radius:18px; background:var(--surface);
            border:1.5px solid var(--line); outline:none; transition:border-color .15s, box-shadow .15s; }
        .field:focus{ border-color:var(--brand); box-shadow:0 0 0 3px rgba(108,75,246,.18); }

        /* Küçük rozet/pill */
        .pill{ display:inline-flex; align-items:center; gap:.3rem; font-size:.82rem; font-weight:600;
            padding:.3rem .6rem; border-radius:10px; background:var(--paper); border:1px solid var(--line); }

        @keyframes pop { from { opacity:0; transform:translateY(10px) scale(.99); } to { opacity:1; transform:none; } }
        .pop{ animation:pop .28s cubic-bezier(.2,.8,.2,1) both; }
        @keyframes rise { from { opacity:0; transform:translateY(16px); } to { opacity:1; transform:none; } }
        .rise{ animation:rise .4s cubic-bezier(.2,.8,.2,1) both; }

        /* Favori (kalp) butonu */
        .fav-btn{ color:#cdc6ee; display:grid; place-items:center; transition:transform .12s, color .15s; }
        .fav-btn:active{ transform:scale(.85); }
        .fav-btn svg{ fill:none; stroke:currentColor; }
        .fav-btn[data-faved="1"]{ color:#ef4444; }
        .fav-btn[data-faved="1"] svg{ fill:currentColor; }

        /* Etiketli favori butonu (detay) — data-faved'e göre metin/ikon değişir */
        .fav-cta{ color:var(--ink); }
        .fav-cta svg{ fill:none; stroke:currentColor; }
        .fav-cta .fav-on{ display:none; }
        .fav-cta[data-faved="1"]{ color:#ef4444; border-color:rgba(239,68,68,.4) !important; background:rgba(239,68,68,.06) !important; }
        .fav-cta[data-faved="1"] svg{ fill:currentColor; }
        .fav-cta[data-faved="1"] .fav-on{ display:inline; }
        .fav-cta[data-faved="1"] .fav-off{ display:none; }
    </style>
</head>
<body class="aura antialiased min-h-screen flex flex-col select-none">
    @yield('content')

    <script>
        // Favori ekle/çıkar — sayfa genelinde delege; dinamik (scroll ile) gelen kalpler de çalışır.
        (function () {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
            document.addEventListener('click', async function (e) {
                const btn = e.target.closest('[data-fav-toggle]');
                if (!btn) return;
                e.preventDefault();
                if (btn.dataset.loading) return;
                btn.dataset.loading = '1';
                try {
                    const res = await fetch(btn.dataset.favUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    });
                    if (res.status === 419) { window.location.reload(); return; }
                    const data = await res.json();
                    // Aynı tarifenin tüm kontrollerini (üst kalp + etiketli buton + listedeki kart) eşitle
                    const url = btn.dataset.favUrl;
                    document.querySelectorAll('[data-fav-toggle]').forEach(function (el) {
                        if (el.dataset.favUrl === url) el.dataset.faved = data.favorited ? '1' : '0';
                    });
                } catch (err) { /* sessiz */ }
                finally { delete btn.dataset.loading; }
            });
        })();
    </script>
</body>
</html>
