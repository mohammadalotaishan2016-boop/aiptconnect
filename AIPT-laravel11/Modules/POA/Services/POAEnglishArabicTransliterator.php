<?php

namespace Modules\POA\Services;

/**
 * English → Arabic rendering for the POA Arabic column.
 * Known words and phrases come from the translation-team dictionary.
 * Everything else is spelled phonetically.
 * Example: "Ahal Al-Sara Group for Trading" → "اهل السراء جروب فور تريدنج"
 *          "limitation" → "ليميتيشن"
 */
class POAEnglishArabicTransliterator
{
    /**
     * Common business / legal English tokens used in GCC POA practice.
     *
     * @var array<string, string>
     */
    protected array $dictionary = [
        'and' => 'اند',
        'or' => 'اور',
        'for' => 'فور',
        'of' => 'اوف',
        'the' => 'ذي',
        'use' => 'يوز',
        'used' => 'يوزد',
        'co' => 'كو',
        'company' => 'كومباني',
        'companies' => 'كومبانيز',
        'corp' => 'كورب',
        'corporation' => 'كوربوريشن',
        'inc' => 'انك',
        'incorporated' => 'انكوربوريتد',
        'ltd' => 'ليمتد',
        'limited' => 'ليميتد',
        'limitation' => 'ليميتيشن',
        'limitations' => 'ليميتيشنز',
        'llc' => 'ال ال سي',
        'llp' => 'ال ال بي',
        'plc' => 'بي ال سي',
        'group' => 'جروب',
        'holding' => 'هولدنج',
        'holdings' => 'هولدنجز',
        'trading' => 'تريدينج',
        'tradings' => 'تريدنجز',
        'trade' => 'تريد',
        'trademark' => 'تريد مارك',
        'trademarks' => 'تريد ماركس',
        'general' => 'جنرال',
        'international' => 'انترناشيونال',
        'national' => 'ناشيونال',
        'services' => 'سيرفسز',
        'service' => 'سيرفس',
        'industries' => 'اندستريز',
        'industry' => 'اندستري',
        'investment' => 'انفستمنت',
        'investments' => 'انفستمنتس',
        'management' => 'مانجمنت',
        'development' => 'ديفلبمنت',
        'engineering' => 'انجنيرنج',
        'construction' => 'كونستركشن',
        'contracting' => 'كونتراكتنج',
        'commercial' => 'كوميرشال',
        'est' => 'است',
        'establishment' => 'استابلشمنت',
        'enterprise' => 'انتربرايز',
        'enterprises' => 'انتربرايزز',
        'partners' => 'بارتنرز',
        'partner' => 'بارتنر',
        'associates' => 'اسوشيتس',
        'technology' => 'تكنولوجي',
        'technologies' => 'تكنولوجيز',
        'solutions' => 'سوليوشنز',
        'solution' => 'سوليوشن',
        'systems' => 'سيستمز',
        'system' => 'سيستم',
        'medical' => 'ميديكال',
        'pharma' => 'فارما',
        'pharmaceutical' => 'فارماسوتيكال',
        'bank' => 'بانك',
        'saudi' => 'سعودي',
        'arabia' => 'ارابيا',
        'kuwait' => 'كويت',
        'bahrain' => 'بحرين',
        'qatar' => 'قطر',
        'oman' => 'عمان',
        'egypt' => 'ايجيبت',
        'dubai' => 'دبي',
        'abu' => 'ابو',
        'dhabi' => 'ظبي',
        'street' => 'ستريت',
        'st' => 'ستريت',
        'road' => 'رود',
        'rd' => 'رود',
        'avenue' => 'افنيو',
        'ave' => 'افنيو',
        'building' => 'بلدنغ',
        'bldg' => 'بلدنغ',
        'floor' => 'فلور',
        'office' => 'اوفس',
        'box' => 'بوكس',
        'po' => 'بي او',
        'p.o' => 'بي او',
        'p.o.' => 'بي او',
    ];

    /**
     * Known Arabic-origin name spellings (overrides pure phonetic).
     *
     * @var array<string, string>
     */
    protected array $nameOverrides = [
        'ahal' => 'اهل',
        'al-sara' => 'السراء',
        'alsara' => 'السراء',
        'sara' => 'سراء',
        'ali' => 'علي',
        'aly' => 'علي',
        'ahmed' => 'احمد',
        'ahmad' => 'احمد',
        'mohamed' => 'محمد',
        'mohammed' => 'محمد',
        'mohammad' => 'محمد',
        'muhammad' => 'محمد',
        'omar' => 'عمر',
        'saleh' => 'صالح',
        'salih' => 'صالح',
        'hassan' => 'حسن',
        'hasan' => 'حسن',
        'hussein' => 'حسين',
        'hussain' => 'حسين',
        'khalid' => 'خالد',
        'khaled' => 'خالد',
        'abdullah' => 'عبدالله',
        'abdallah' => 'عبدالله',
        'abdul' => 'عبد',
        'abd' => 'عبد',
        'allah' => 'الله',
        'faisal' => 'فيصل',
        'faysal' => 'فيصل',
        'yousef' => 'يوسف',
        'youssef' => 'يوسف',
        'yusuf' => 'يوسف',
        'yusef' => 'يوسف',
        'ibrahim' => 'ابراهيم',
        'ebrahim' => 'ابراهيم',
        'ismail' => 'اسماعيل',
        'esmail' => 'اسماعيل',
        'mustafa' => 'مصطفى',
        'mostafa' => 'مصطفى',
        'mahmoud' => 'محمود',
        'mahmud' => 'محمود',
        'hamad' => 'حمد',
        'hamed' => 'حامد',
        'hamid' => 'حامد',
        'nasser' => 'ناصر',
        'naser' => 'ناصر',
        'saud' => 'سعود',
        'sultan' => 'سلطان',
        'karim' => 'كريم',
        'kareem' => 'كريم',
        'aziz' => 'عزيز',
        'adel' => 'عادل',
        'amr' => 'عمرو',
        'othman' => 'عثمان',
        'osman' => 'عثمان',
        'fatima' => 'فاطمة',
        'aisha' => 'عائشة',
    ];

    /**
     * Multi-word and punctuated entries from the team sheet.
     *
     * @var array<string, string>
     */
    protected array $teamPhrases = [];

    public function __construct()
    {
        $team = require __DIR__.'/poa_team_dictionary.php';
        $this->teamPhrases = $team['phrases'];
        $this->dictionary = array_merge($this->dictionary, $team['words']);
    }

    public function transliterate(?string $text): string
    {
        $text = trim((string) $text);
        if ($text === '') {
            return '';
        }

        // Already Arabic-dominant — keep as-is
        if ($this->isMostlyArabic($text)) {
            return $text;
        }

        $text = $this->applyTeamPhrases($text);

        // Split into tokens while keeping separators
        $parts = preg_split('/(\s+|[,.;:\/\\\\|()\[\]{}"\']+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $text;
        }

        $out = '';
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            if (preg_match('/^[\s,.;:\/\\\\|()\[\]{}"\']+$/u', $part)) {
                $out .= $part;
                continue;
            }
            if (preg_match('/^\d+([.\-\/]\d+)*$/u', $part)) {
                $out .= $part;
                continue;
            }

            $out .= $this->transliterateToken($part);
        }

        return trim(preg_replace('/\s{2,}/u', ' ', $out) ?? $out);
    }

    /**
     * Arabic column text for an applicant name or address.
     * Real Arabic is kept. Latin text is spelled from the English value.
     */
    public function spellApplicant(?string $arabic, ?string $english): string
    {
        $arabic = trim((string) $arabic);
        $english = trim((string) $english);

        if ($arabic !== '' && $this->isMostlyArabic($arabic)) {
            return $arabic;
        }

        $source = $english !== '' ? $english : $arabic;

        return $this->transliterate($this->unwrapQuotes($source));
    }

    protected function unwrapQuotes(string $text): string
    {
        $text = trim($text);

        return trim(preg_replace('/^[\'"«»]+|[\'"«»]+$/u', '', $text) ?? $text);
    }

    /**
     * Replace team phrases before punctuation is split off the words.
     */
    protected function applyTeamPhrases(string $text): string
    {
        $phrases = $this->teamPhrases;
        uksort($phrases, function (string $a, string $b): int {
            return mb_strlen($b) <=> mb_strlen($a);
        });

        foreach ($phrases as $from => $to) {
            $pattern = '/(?<![\p{L}\p{N}])'.preg_quote($from, '/').'(?![\p{L}\p{N}])/iu';
            $text = preg_replace_callback($pattern, static function () use ($to) {
                return $to;
            }, $text) ?? $text;
        }

        return $text;
    }

    protected function transliterateToken(string $token): string
    {
        $raw = $token;

        // The team sheet spells these two differently by case.
        if ($raw === 'China' || $raw === 'CHINA') {
            return 'الصين';
        }
        if ($raw === 'Luggage') {
            return 'لاجيدج';
        }

        $lower = mb_strtolower($token, 'UTF-8');

        // Strip trailing punctuation already handled by splitter; keep inner hyphens
        $key = rtrim($lower, '.');

        if (isset($this->nameOverrides[$key])) {
            return $this->nameOverrides[$key];
        }

        // Al-Name → ال + name
        if (preg_match('/^al[- ](.+)$/iu', $key, $m)) {
            $rest = $m[1];
            if (isset($this->nameOverrides[$rest])) {
                return 'ال'.$this->nameOverrides[$rest];
            }
            if (isset($this->nameOverrides['al-'.$rest])) {
                return $this->nameOverrides['al-'.$rest];
            }

            return 'ال'.$this->phonetic($rest);
        }

        if (isset($this->dictionary[$key])) {
            return $this->dictionary[$key];
        }

        // Mixed Arabic/Latin — leave unchanged
        if (preg_match('/\p{Arabic}/u', $raw)) {
            return $raw;
        }

        return $this->phonetic($key);
    }

    protected function phonetic(string $word): string
    {
        $word = $this->foldLatin($word);
        $word = $this->applyEnglishSounds($word);

        // Digraphs first
        $map = [
            'sch' => 'ش',
            'tch' => 'تش',
            'tion' => 'شن',
            'sion' => 'جن',
            'ough' => 'او',
            'augh' => 'او',
            'eigh' => 'اي',
            'ph' => 'ف',
            'th' => 'ث',
            'sh' => 'ش',
            'ch' => 'تش',
            'kh' => 'خ',
            'gh' => 'غ',
            'wh' => 'و',
            'qu' => 'كو',
            'ck' => 'ك',
            'ng' => 'نج',
            'oo' => 'وو',
            'ee' => 'ي',
            'aa' => 'ا',
            'ou' => 'او',
            'ow' => 'او',
            'ai' => 'اي',
            'ay' => 'اي',
            'ei' => 'اي',
            'ey' => 'ي',
            'ea' => 'ي',
            'oa' => 'و',
            'oe' => 'و',
            'ue' => 'و',
            'ui' => 'وي',
            'ie' => 'ي',
        ];

        foreach ($map as $from => $to) {
            $word = str_replace($from, $to, $word);
        }

        $letters = [
            'a' => 'ا',
            'b' => 'ب',
            'c' => 'ك',
            'd' => 'د',
            'e' => 'ي',
            'f' => 'ف',
            'g' => 'ج',
            'h' => 'ه',
            'i' => 'ي',
            'j' => 'ج',
            'k' => 'ك',
            'l' => 'ل',
            'm' => 'م',
            'n' => 'ن',
            'o' => 'و',
            'p' => 'ب',
            'q' => 'ق',
            'r' => 'ر',
            's' => 'س',
            't' => 'ت',
            'u' => 'و',
            'v' => 'ف',
            'w' => 'و',
            'x' => 'كس',
            'y' => 'ي',
            'z' => 'ز',
        ];

        $out = '';
        $chars = preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($chars as $ch) {
            if ($ch === '-' || $ch === '_') {
                $out .= ' ';
                continue;
            }
            $out .= $letters[$ch] ?? $ch;
        }

        return $out;
    }

    /**
     * Silent e is not written, and the s in close/closed is z.
     * house/base keep s. wanted/needed keep the e of -ed.
     */
    protected function applyEnglishSounds(string $word): string
    {
        $unvoiced = array_flip([
            'base', 'based', 'case', 'cased', 'chase', 'chased',
            'house', 'housed', 'mouse', 'horse', 'course', 'loose',
            'sense', 'else', 'false', 'purchase', 'purpose', 'promise',
            'license', 'licence', 'practice', 'practise', 'response',
            'expense', 'increase', 'release', 'precise', 'dense', 'tense',
            'pulse', 'verse', 'universe', 'collapse', 'immerse',
        ]);

        if (! isset($unvoiced[$word]) && preg_match('/[aeiou]s(?:e|ed)$/', $word)) {
            $word = preg_replace('/se(d)?$/', 'z$1', $word) ?? $word;
        }

        // closed → clozd, named → namd. wanted and needed keep their e.
        $word = preg_replace('/([^td])ed$/', '$1d', $word) ?? $word;

        if (strlen($word) >= 4 && preg_match('/[^aeiou]e$/', $word) && ! str_ends_with($word, 'ee')) {
            $word = substr($word, 0, -1);
        }

        return $word;
    }

    /**
     * Map Turkish and other Latin-extension letters onto the English spelling table.
     */
    protected function foldLatin(string $word): string
    {
        $word = mb_strtolower($word, 'UTF-8');
        $word = str_replace(["\u{0307}", '’', "'", '‘', '´', '`'], '', $word);
        $word = strtr($word, [
            'ı' => 'i',
            'ş' => 'sh',
            'ğ' => 'gh',
            'ç' => 'ch',
            'ö' => 'o',
            'ü' => 'u',
            'ä' => 'a',
            'ë' => 'e',
            'ï' => 'i',
            'â' => 'a',
            'î' => 'i',
            'û' => 'u',
            'é' => 'e',
            'è' => 'e',
            'ê' => 'e',
            'á' => 'a',
            'à' => 'a',
            'ó' => 'o',
            'ò' => 'o',
            'ú' => 'u',
            'ñ' => 'n',
            'ß' => 'ss',
        ]);

        return $word;
    }

    protected function isMostlyArabic(string $text): bool
    {
        $letters = preg_replace('/[^\p{L}]/u', '', $text) ?? '';
        if ($letters === '') {
            return false;
        }

        $arabic = preg_match_all('/\p{Arabic}/u', $letters) ?: 0;
        $total = mb_strlen($letters, 'UTF-8');

        return $total > 0 && ($arabic / $total) >= 0.5;
    }
}
