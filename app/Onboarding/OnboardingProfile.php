<?php

namespace App\Onboarding;

/**
 * Mobil onboarding akışının ürettiği kullanıcı profili.
 *
 * Tüm alanlar wizard cevaplarından gelir; ProfileMatcher bunu tariffs
 * sorgusuna (filtre + sıralama) çevirir. DB'de saklanmaz — webview
 * tarafında localStorage'da tutulur, her istekte query string ile gelir.
 */
class OnboardingProfile
{
    /** @param list<string> $flags */
    public function __construct(
        public readonly string $intent,            // yeni_hat | tasima
        public readonly ?string $currentOperator,  // tasima: mevcut operatör slug'ı (listeden çıkarılır)
        public readonly ?int $currentPayment,      // tasima: şu anki aylık ödeme (tasarruf hesabı)
        public readonly ?string $switchReason,     // tasima: ucuz|internet|dakika|5g (birincil sıralama)
        public readonly ?string $lineFor,          // yeni_hat: kendim|cocuk|aile|kisa_sureli
        public readonly ?string $type,             // faturali|faturasiz (null = farketmez)
        public readonly string $usageData,         // dusuk|orta|yuksek|sinirsiz
        public readonly ?int $budgetMax,           // aylık bütçe tavanı (₺), null = önemli değil
        public readonly array $flags,              // 5g, taahhutsuz, ogrenci, genc
    ) {}

    public static function fromArray(array $data): self
    {
        $intent = in_array($data['intent'] ?? null, ['yeni_hat', 'tasima'], true)
            ? $data['intent']
            : 'yeni_hat';

        $type = in_array($data['type'] ?? null, ['faturali', 'faturasiz'], true)
            ? $data['type']
            : null;

        $usage = in_array($data['usage_data'] ?? null, ['dusuk', 'orta', 'yuksek', 'sinirsiz'], true)
            ? $data['usage_data']
            : 'orta';

        $flags = array_values(array_intersect(
            (array) ($data['flags'] ?? []),
            ['5g', 'taahhutsuz', 'ogrenci', 'genc'],
        ));

        // "kısa süreli" hat → taahhütsüz olmalı (kısa kullanım için bağlanma istenmez)
        $lineFor = $data['line_for'] ?? null;
        if ($lineFor === 'kisa_sureli' && ! in_array('taahhutsuz', $flags, true)) {
            $flags[] = 'taahhutsuz';
        }

        return new self(
            intent: $intent,
            currentOperator: $intent === 'tasima' ? ($data['current_operator'] ?? null) : null,
            currentPayment: isset($data['current_payment']) && is_numeric($data['current_payment'])
                ? (int) $data['current_payment']
                : null,
            switchReason: $intent === 'tasima'
                ? (in_array($data['switch_reason'] ?? null, ['ucuz', 'internet', 'dakika', '5g'], true) ? $data['switch_reason'] : null)
                : null,
            lineFor: $intent === 'yeni_hat'
                ? (in_array($lineFor, ['kendim', 'cocuk', 'aile', 'kisa_sureli'], true) ? $lineFor : null)
                : null,
            type: $type,
            usageData: $usage,
            budgetMax: isset($data['budget_max']) && is_numeric($data['budget_max']) && (int) $data['budget_max'] > 0
                ? (int) $data['budget_max']
                : null,
            flags: $flags,
        );
    }

    public function isTasima(): bool
    {
        return $this->intent === 'tasima';
    }

    public function hasFlag(string $flag): bool
    {
        return in_array($flag, $this->flags, true);
    }

    /** Yaşam tarzı kartının karşılık geldiği minimum internet (GB). null = alt sınır yok. */
    public function minInternetGb(): ?float
    {
        return match ($this->usageData) {
            'orta' => 10,
            'yuksek' => 20,
            'sinirsiz' => 50,
            default => null, // dusuk
        };
    }

    /** Bu profil ekrana "yılda X ₺ tasarruf" rozeti gösterilebilir mi? */
    public function canShowSavings(): bool
    {
        return $this->isTasima() && $this->currentPayment !== null && $this->currentPayment > 0;
    }

    /**
     * Profili insan-okunur satırlara çevirir (Profil Detay ekranı için).
     *
     * @param  string|null  $operatorName  current_operator slug'ının görünen adı
     * @return list<array{icon:string,label:string,value:string}>
     */
    public function describe(?string $operatorName = null): array
    {
        $rows = [];

        $rows[] = [
            'icon' => $this->isTasima() ? '🔄' : '🆕',
            'label' => 'Ne istiyorsun',
            'value' => $this->isTasima() ? 'Numara taşıma' : 'Yeni hat',
        ];

        if ($this->isTasima()) {
            if ($operatorName) {
                $rows[] = ['icon' => '📡', 'label' => 'Mevcut operatör', 'value' => $operatorName];
            }
            if ($this->currentPayment) {
                $rows[] = ['icon' => '💸', 'label' => 'Şu anki ödeme', 'value' => self::PAYMENT_LABELS[$this->currentPayment] ?? ('~'.$this->currentPayment.' ₺/ay')];
            }
            if ($this->switchReason) {
                $rows[] = ['icon' => '🎯', 'label' => 'Taşıma nedeni', 'value' => self::REASON_LABELS[$this->switchReason] ?? $this->switchReason];
            }
        } else {
            if ($this->lineFor) {
                $rows[] = ['icon' => '👤', 'label' => 'Hat kimin için', 'value' => self::LINE_FOR_LABELS[$this->lineFor] ?? $this->lineFor];
            }
            $rows[] = ['icon' => '🧾', 'label' => 'Hat tipi', 'value' => $this->type === null ? 'Farketmez' : ($this->type === 'faturali' ? 'Faturalı' : 'Faturasız')];
        }

        $rows[] = ['icon' => '📶', 'label' => 'İnternet kullanımı', 'value' => self::USAGE_LABELS[$this->usageData] ?? $this->usageData];
        $rows[] = ['icon' => '💰', 'label' => 'Aylık bütçe', 'value' => $this->budgetMax === null ? 'Önemli değil' : (self::BUDGET_LABELS[$this->budgetMax] ?? ('≤ '.$this->budgetMax.' ₺'))];

        if ($this->flags) {
            $rows[] = [
                'icon' => '⭐',
                'label' => 'Önemli olanlar',
                'value' => implode(', ', array_map(fn ($f) => self::FLAG_LABELS[$f] ?? $f, $this->flags)),
            ];
        }

        return $rows;
    }

    private const PAYMENT_LABELS = [125 => '150 ₺ altı', 200 => '150 – 250 ₺', 325 => '250 – 400 ₺', 475 => '400 ₺ üzeri'];

    private const REASON_LABELS = ['ucuz' => 'Daha ucuz olsun', 'internet' => 'Daha çok internet', 'dakika' => 'Daha çok dakika', '5g' => '5G istiyorum'];

    private const LINE_FOR_LABELS = ['kendim' => 'Kendim için', 'cocuk' => 'Çocuğum için', 'aile' => 'Aile / ek hat', 'kisa_sureli' => 'Kısa süreli ihtiyaç'];

    private const USAGE_LABELS = ['dusuk' => 'Az kullanırım', 'orta' => 'Sosyal medya + müzik', 'yuksek' => 'Video / dizi', 'sinirsiz' => 'Oyun / hep açık'];

    private const BUDGET_LABELS = [200 => '200 ₺ altı', 400 => '200 – 400 ₺', 600 => '400 – 600 ₺'];

    private const FLAG_LABELS = ['5g' => '5G olsun', 'taahhutsuz' => 'Taahhüt istemem', 'ogrenci' => 'Öğrenciyim', 'genc' => '18–25 yaş'];
}
