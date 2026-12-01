@extends('mobile.layout')

@section('title', 'Sana en uygun tarifeyi bulalım')

@section('content')
<div class="flex flex-col min-h-screen">

    {{-- Üst bar: geri + marka + (ilk adımda) atla. İlerleme çizgisi yok. --}}
    <header class="safe-t px-5 pb-2 flex items-center gap-3">
        <button id="backBtn" type="button"
                class="shrink-0 w-10 h-10 rounded-full bg-white border border-[var(--line)] text-[var(--muted)] text-lg hidden items-center justify-center active:scale-95 transition">
            ‹
        </button>
        <span class="logo mx-auto"><span class="mark">≈</span><span class="grad-text">tarife</span></span>
        <a id="skipBtn" href="{{ route('mobile.tariffs') }}"
           class="shrink-0 text-sm font-semibold text-[var(--muted)] hidden">Atla ›</a>
    </header>

    {{-- Soru gövdesi --}}
    <main class="flex-1 px-5 pt-4 pb-28">
        <div id="stepHost"></div>
    </main>

    {{-- Alt eylem çubuğu (çoklu seçim adımlarında "Devam") --}}
    <div id="footer" class="fixed inset-x-0 bottom-0 safe-b px-5 pt-3 bg-gradient-to-t from-[var(--paper)] via-[var(--paper)] to-transparent hidden">
        <button id="continueBtn" type="button" class="btn btn-grad">Devam et</button>
    </div>
</div>

<script>
(function () {
    const OPERATORS = @json($operators);
    const RESULTS_URL = @json(route('mobile.results'));
    const STORAGE_KEY = 'tarife_profile_v1';

    // --- Adım tanımları (veri-güdümlü). show(a): bu adım gösterilsin mi? ---
    const STEPS = [
        {
            key: 'intent', kind: 'single',
            title: 'Ne yapmak istiyorsun?',
            subtitle: 'Sana göre yönlendirelim.',
            options: [
                { value: 'yeni_hat', icon: '🆕', label: 'Yeni hat almak', desc: 'Henüz hattım yok ya da ek hat istiyorum' },
                { value: 'tasima',   icon: '🔄', label: 'Numaramı taşımak', desc: 'Mevcut numaramla operatör değiştireceğim' },
            ],
        },

        // --- Yeni hat dalı ---
        {
            key: 'line_for', kind: 'single',
            show: a => a.intent === 'yeni_hat',
            title: 'Hat kimin için?',
            options: [
                { value: 'kendim',      icon: '🙋', label: 'Kendim için' },
                { value: 'cocuk',       icon: '🧒', label: 'Çocuğum için' },
                { value: 'aile',        icon: '👨‍👩‍👧', label: 'Aile / ek hat' },
                { value: 'kisa_sureli', icon: '⏳', label: 'Kısa süreli ihtiyaç', desc: 'Geçici kullanım, taahhüt istemem' },
            ],
        },
        {
            key: 'type', kind: 'single',
            show: a => a.intent === 'yeni_hat',
            title: 'Faturalı mı, faturasız mı?',
            options: [
                { value: 'faturali',  icon: '🧾', label: 'Faturalı', desc: 'Aylık fatura, genelde daha bol paket' },
                { value: 'faturasiz', icon: '💳', label: 'Faturasız', desc: 'Ön ödemeli, taahhütsüz' },
                { value: '',          icon: '🤷', label: 'Farketmez', desc: 'En uygunu hangisiyse' },
            ],
        },

        // --- Taşıma dalı ---
        {
            key: 'current_operator', kind: 'single',
            show: a => a.intent === 'tasima',
            title: 'Şu an hangi operatördesin?',
            subtitle: 'Bu operatörü listeden çıkaracağız.',
            options: OPERATORS.map(o => ({ value: o.slug, icon: '📡', label: o.name })),
        },
        {
            key: 'current_payment', kind: 'single',
            show: a => a.intent === 'tasima',
            title: 'Şu an ayda ne kadar ödüyorsun?',
            subtitle: 'Ne kadar tasarruf edeceğini hesaplayalım.',
            options: [
                { value: '125', icon: '💸', label: '150 ₺ altı' },
                { value: '200', icon: '💸', label: '150 – 250 ₺' },
                { value: '325', icon: '💸', label: '250 – 400 ₺' },
                { value: '475', icon: '💸', label: '400 ₺ üzeri' },
                { value: '',    icon: '🤔', label: 'Bilmiyorum' },
            ],
        },
        {
            key: 'switch_reason', kind: 'single',
            show: a => a.intent === 'tasima',
            title: 'Neden taşımak istiyorsun?',
            subtitle: 'Sıralamayı buna göre yapacağız.',
            options: [
                { value: 'ucuz',     icon: '🤑', label: 'Daha ucuz olsun' },
                { value: 'internet', icon: '📶', label: 'Daha çok internet' },
                { value: 'dakika',   icon: '📞', label: 'Daha çok dakika' },
                { value: '5g',       icon: '🚀', label: '5G istiyorum' },
            ],
        },

        // --- Ortak sorular ---
        {
            key: 'usage_data', kind: 'single',
            title: 'İnterneti en çok ne için kullanırsın?',
            options: [
                { value: 'dusuk',    icon: '📩', label: 'Az kullanırım', desc: 'Mesajlaşma, mail, harita' },
                { value: 'orta',     icon: '📱', label: 'Sosyal medya + müzik', desc: 'Instagram, Spotify…' },
                { value: 'yuksek',   icon: '🎬', label: 'Video / dizi', desc: 'YouTube, Netflix' },
                { value: 'sinirsiz', icon: '🎮', label: 'Oyun / hep açık', desc: 'En bol internet lazım' },
            ],
        },
        {
            key: 'budget_max', kind: 'single',
            title: 'Aylık bütçen ne kadar?',
            options: [
                { value: '200', icon: '🟢', label: '200 ₺ altı' },
                { value: '400', icon: '🟡', label: '200 – 400 ₺' },
                { value: '600', icon: '🟠', label: '400 – 600 ₺' },
                { value: '',    icon: '⭐', label: 'Önemli değil', desc: 'En iyisi olsun' },
            ],
        },
        {
            key: 'flags', kind: 'multi', optional: true,
            title: 'Senin için önemli olanlar?',
            subtitle: 'İstediğini seç, yoksa geç.',
            options: [
                { value: '5g',         icon: '🚀', label: '5G olsun' },
                { value: 'taahhutsuz', icon: '🔓', label: 'Taahhüt istemem' },
                { value: 'ogrenci',    icon: '🎓', label: 'Öğrenciyim' },
                { value: 'genc',       icon: '🧑', label: '18–25 yaşındayım' },
            ],
        },
    ];

    // --- Durum ---
    let answers = {};
    let history = [];            // gezilen adım indeksleri (geri için)
    let current = -1;

    const host = document.getElementById('stepHost');
    const backBtn = document.getElementById('backBtn');
    const skipBtn = document.getElementById('skipBtn');
    const footer = document.getElementById('footer');
    const continueBtn = document.getElementById('continueBtn');

    function nextIndex(from) {
        for (let i = from + 1; i < STEPS.length; i++) {
            const s = STEPS[i];
            if (!s.show || s.show(answers)) return i;
        }
        return -1; // bitti
    }

    function render(i) {
        current = i;
        const step = STEPS[i];

        const first = history.length === 0;
        backBtn.classList.toggle('hidden', first);
        backBtn.classList.toggle('flex', !first);
        // "Atla" yalnızca ilk ekranda: soruları geçip tarifelere git
        skipBtn.classList.toggle('hidden', !first);

        const isMulti = step.kind === 'multi';
        const selected = isMulti ? (answers[step.key] || []) : answers[step.key];

        host.innerHTML = `
            <div class="pop">
                <h1 class="text-[1.7rem] font-extrabold leading-tight tracking-tight mb-1">${step.title}</h1>
                ${step.subtitle ? `<p class="text-[var(--muted)] mb-6">${step.subtitle}</p>` : '<div class="mb-6"></div>'}
                <div class="space-y-3">
                    ${step.options.map(o => optionHtml(step, o, selected)).join('')}
                </div>
            </div>`;

        host.querySelectorAll('[data-val]').forEach(el => {
            el.addEventListener('click', () => pick(step, el.dataset.val));
        });

        footer.classList.toggle('hidden', !isMulti);
        if (isMulti) {
            continueBtn.textContent = (selected && selected.length) ? 'Devam et' : 'Geç';
        }
        window.scrollTo(0, 0);
    }

    function optionHtml(step, o, selected) {
        const isMulti = step.kind === 'multi';
        const active = isMulti ? selected.includes(o.value) : selected === o.value;
        const trailing = isMulti
            ? `<span class="chk">${active ? '✓' : ''}</span>`
            : `<span class="arr">›</span>`;
        return `
            <button type="button" data-val="${o.value}" class="opt${active ? ' is-active' : ''}">
                <span class="ic">${o.icon || ''}</span>
                <span class="flex-1 min-w-0">
                    <span class="block font-semibold">${o.label}</span>
                    ${o.desc ? `<span class="block text-sm text-[var(--muted)]">${o.desc}</span>` : ''}
                </span>
                ${trailing}
            </button>`;
    }

    function pick(step, val) {
        if (step.kind === 'multi') {
            const set = new Set(answers[step.key] || []);
            set.has(val) ? set.delete(val) : set.add(val);
            answers[step.key] = [...set];
            render(current);
            return;
        }
        answers[step.key] = val;
        advance();
    }

    function advance() {
        const ni = nextIndex(current);
        if (ni === -1) return finish();
        history.push(current);
        render(ni);
    }

    function back() {
        if (!history.length) return;
        current = history.pop();
        render(current);
    }

    function finish() {
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(answers)); } catch (e) {}

        const qs = new URLSearchParams();
        Object.entries(answers).forEach(([k, v]) => {
            if (Array.isArray(v)) v.forEach(item => qs.append(k + '[]', item));
            else if (v !== '' && v != null) qs.append(k, v);
        });
        window.location.href = RESULTS_URL + '?' + qs.toString();
    }

    backBtn.addEventListener('click', back);
    continueBtn.addEventListener('click', advance);

    render(0);
})();
</script>
@endsection
