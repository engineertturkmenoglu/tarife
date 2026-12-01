@php
    /** @var string $active  kesfet|tarifeler|ozel|profil */
    $active = $active ?? '';
    $tabs = [
        ['key' => 'kesfet',    'label' => 'Keşfet',    'url' => route('mobile.onboarding')],
        ['key' => 'tarifeler', 'label' => 'Tarifeler', 'url' => route('mobile.tariffs')],
        ['key' => 'favoriler', 'label' => 'Favoriler', 'url' => route('mobile.favorites')],
        ['key' => 'ozel',      'label' => 'Bana Özel', 'url' => route('mobile.results')],
        ['key' => 'profil',    'label' => 'Profilim',  'url' => route('mobile.profile')],
    ];
@endphp

<nav class="fixed inset-x-0 bottom-0 z-30 border-t border-[var(--line)] safe-b"
     style="background:rgba(255,255,255,.88); backdrop-filter:saturate(160%) blur(12px); -webkit-backdrop-filter:saturate(160%) blur(12px);">
    <div class="grid grid-cols-5">
        @foreach($tabs as $t)
            @php $on = $active === $t['key']; @endphp
            <a href="{{ $t['url'] }}"
               class="relative flex flex-col items-center gap-1 pt-2.5 pb-1.5 text-[10px] font-semibold whitespace-nowrap active:scale-95 transition"
               style="color:{{ $on ? 'var(--brand)' : 'var(--muted)' }};">
                @if($on)
                    <span class="absolute top-0 h-[3px] w-9 rounded-full" style="background:linear-gradient(90deg,var(--brand),var(--brand2));"></span>
                @endif

                @switch($t['key'])
                    @case('kesfet')
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5 5-2Z"/>
                        </svg>
                        @break
                    @case('tarifeler')
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="4" rx="1.5"/><rect x="3" y="11" width="18" height="4" rx="1.5"/><rect x="3" y="18" width="12" height="2.5" rx="1.25"/>
                        </svg>
                        @break
                    @case('favoriler')
                        <svg width="23" height="23" viewBox="0 0 24 24" fill="{{ $on ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                        </svg>
                        @break
                    @case('ozel')
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="{{ $on ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3.5l2.2 5 5 .8-3.6 3.5.9 5L12 20.5 7.5 18l.9-5L4.8 9.3l5-.8L12 3.5Z"/>
                        </svg>
                        @break
                    @case('profil')
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.6 3.1-6 7-6s7 2.4 7 6"/>
                        </svg>
                        @break
                @endswitch

                <span>{{ $t['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
