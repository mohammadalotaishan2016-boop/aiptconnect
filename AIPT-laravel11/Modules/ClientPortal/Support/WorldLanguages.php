<?php

namespace Modules\ClientPortal\Support;

class WorldLanguages
{
    /**
     * ISO 639-1 languages. Chinese is zh (中文).
     *
     * @return array<string, array{en: string, native: string}>
     */
    public static function all(): array
    {
        $languages = [
            'aa' => ['Afar', 'Afar'],
            'ab' => ['Abkhaz', 'Аԥсшәа'],
            'af' => ['Afrikaans', 'Afrikaans'],
            'ak' => ['Akan', 'Akan'],
            'am' => ['Amharic', 'አማርኛ'],
            'ar' => ['Arabic', 'العربية'],
            'an' => ['Aragonese', 'Aragonés'],
            'as' => ['Assamese', 'অসমীয়া'],
            'av' => ['Avaric', 'Авар'],
            'ae' => ['Avestan', 'Avesta'],
            'ay' => ['Aymara', 'Aymar aru'],
            'az' => ['Azerbaijani', 'Azərbaycan'],
            'ba' => ['Bashkir', 'Башҡорт'],
            'bm' => ['Bambara', 'Bamanankan'],
            'be' => ['Belarusian', 'Беларуская'],
            'bn' => ['Bengali', 'বাংলা'],
            'bi' => ['Bislama', 'Bislama'],
            'bo' => ['Tibetan', 'བོད་སྐད'],
            'bs' => ['Bosnian', 'Bosanski'],
            'br' => ['Breton', 'Brezhoneg'],
            'bg' => ['Bulgarian', 'Български'],
            'ca' => ['Catalan', 'Català'],
            'cs' => ['Czech', 'Čeština'],
            'ch' => ['Chamorro', 'Chamoru'],
            'ce' => ['Chechen', 'Нохчийн'],
            'cu' => ['Church Slavic', 'Словѣньскъ'],
            'cv' => ['Chuvash', 'Чӑваш'],
            'kw' => ['Cornish', 'Kernewek'],
            'co' => ['Corsican', 'Corsu'],
            'cr' => ['Cree', 'ᓀᐦᐃᔭᐍᐏᐣ'],
            'cy' => ['Welsh', 'Cymraeg'],
            'da' => ['Danish', 'Dansk'],
            'de' => ['German', 'Deutsch'],
            'dv' => ['Divehi', 'ދިވެހި'],
            'dz' => ['Dzongkha', 'རྫོང་ཁ'],
            'el' => ['Greek', 'Ελληνικά'],
            'en' => ['English', 'English'],
            'eo' => ['Esperanto', 'Esperanto'],
            'et' => ['Estonian', 'Eesti'],
            'eu' => ['Basque', 'Euskara'],
            'ee' => ['Ewe', 'Eʋegbe'],
            'fo' => ['Faroese', 'Føroyskt'],
            'fa' => ['Persian', 'فارسی'],
            'fj' => ['Fijian', 'Na Vosa Vakaviti'],
            'fi' => ['Finnish', 'Suomi'],
            'fr' => ['French', 'Français'],
            'fy' => ['Western Frisian', 'Frysk'],
            'ff' => ['Fulah', 'Fulfulde'],
            'gd' => ['Scottish Gaelic', 'Gàidhlig'],
            'ga' => ['Irish', 'Gaeilge'],
            'gl' => ['Galician', 'Galego'],
            'gv' => ['Manx', 'Gaelg'],
            'gn' => ['Guarani', 'Avañeẽ'],
            'gu' => ['Gujarati', 'ગુજરાતી'],
            'ht' => ['Haitian', 'Kreyòl ayisyen'],
            'ha' => ['Hausa', 'Hausa'],
            'he' => ['Hebrew', 'עברית'],
            'hz' => ['Herero', 'Otjiherero'],
            'hi' => ['Hindi', 'हिन्दी'],
            'ho' => ['Hiri Motu', 'Hiri Motu'],
            'hr' => ['Croatian', 'Hrvatski'],
            'hu' => ['Hungarian', 'Magyar'],
            'hy' => ['Armenian', 'Հայերեն'],
            'ig' => ['Igbo', 'Igbo'],
            'io' => ['Ido', 'Ido'],
            'ii' => ['Sichuan Yi', 'ꆈꌠꉙ'],
            'iu' => ['Inuktitut', 'ᐃᓄᒃᑎᑐᑦ'],
            'ie' => ['Interlingue', 'Interlingue'],
            'ia' => ['Interlingua', 'Interlingua'],
            'id' => ['Indonesian', 'Bahasa Indonesia'],
            'ik' => ['Inupiaq', 'Iñupiaq'],
            'is' => ['Icelandic', 'Íslenska'],
            'it' => ['Italian', 'Italiano'],
            'jv' => ['Javanese', 'Basa Jawa'],
            'ja' => ['Japanese', '日本語'],
            'kl' => ['Kalaallisut', 'Kalaallisut'],
            'kn' => ['Kannada', 'ಕನ್ನಡ'],
            'ks' => ['Kashmiri', 'कॉशुर'],
            'ka' => ['Georgian', 'ქართული'],
            'kr' => ['Kanuri', 'Kanuri'],
            'kk' => ['Kazakh', 'Қазақша'],
            'km' => ['Khmer', 'ខ្មែរ'],
            'ki' => ['Kikuyu', 'Gĩkũyũ'],
            'rw' => ['Kinyarwanda', 'Ikinyarwanda'],
            'ky' => ['Kyrgyz', 'Кыргызча'],
            'kv' => ['Komi', 'Коми'],
            'kg' => ['Kongo', 'Kikongo'],
            'ko' => ['Korean', '한국어'],
            'kj' => ['Kuanyama', 'Kuanyama'],
            'ku' => ['Kurdish', 'Kurdî'],
            'lo' => ['Lao', 'ລາວ'],
            'la' => ['Latin', 'Latina'],
            'lv' => ['Latvian', 'Latviešu'],
            'li' => ['Limburgish', 'Limburgs'],
            'ln' => ['Lingala', 'Lingála'],
            'lt' => ['Lithuanian', 'Lietuvių'],
            'lb' => ['Luxembourgish', 'Lëtzebuergesch'],
            'lu' => ['Luba-Katanga', 'Tshiluba'],
            'lg' => ['Ganda', 'Luganda'],
            'mh' => ['Marshallese', 'Kajin M̧ajeļ'],
            'ml' => ['Malayalam', 'മലയാളം'],
            'mr' => ['Marathi', 'मराठी'],
            'mk' => ['Macedonian', 'Македонски'],
            'mg' => ['Malagasy', 'Malagasy'],
            'mt' => ['Maltese', 'Malti'],
            'mn' => ['Mongolian', 'Монгол'],
            'mi' => ['Māori', 'Māori'],
            'ms' => ['Malay', 'Bahasa Melayu'],
            'my' => ['Burmese', 'မြန်မာ'],
            'na' => ['Nauru', 'Dorerin Naoero'],
            'nv' => ['Navajo', 'Diné bizaad'],
            'nr' => ['South Ndebele', 'isiNdebele'],
            'nd' => ['North Ndebele', 'isiNdebele'],
            'ng' => ['Ndonga', 'Owambo'],
            'ne' => ['Nepali', 'नेपाली'],
            'nl' => ['Dutch', 'Nederlands'],
            'nn' => ['Norwegian Nynorsk', 'Norsk nynorsk'],
            'nb' => ['Norwegian Bokmål', 'Norsk bokmål'],
            'no' => ['Norwegian', 'Norsk'],
            'ny' => ['Chichewa', 'Chichewa'],
            'oc' => ['Occitan', 'Occitan'],
            'oj' => ['Ojibwa', 'Anishinaabemowin'],
            'or' => ['Odia', 'ଓଡ଼ିଆ'],
            'om' => ['Oromo', 'Oromoo'],
            'os' => ['Ossetian', 'Ирон'],
            'pa' => ['Punjabi', 'ਪੰਜਾਬੀ'],
            'pi' => ['Pali', 'पालि'],
            'pl' => ['Polish', 'Polski'],
            'pt' => ['Portuguese', 'Português'],
            'ps' => ['Pashto', 'پښتو'],
            'qu' => ['Quechua', 'Runa Simi'],
            'rm' => ['Romansh', 'Rumantsch'],
            'ro' => ['Romanian', 'Română'],
            'rn' => ['Kirundi', 'Ikirundi'],
            'ru' => ['Russian', 'Русский'],
            'sg' => ['Sango', 'Sängö'],
            'sa' => ['Sanskrit', 'संस्कृतम्'],
            'si' => ['Sinhala', 'සිංහල'],
            'sk' => ['Slovak', 'Slovenčina'],
            'sl' => ['Slovenian', 'Slovenščina'],
            'se' => ['Northern Sami', 'Davvisámegiella'],
            'sm' => ['Samoan', 'Gagana Samoa'],
            'sn' => ['Shona', 'chiShona'],
            'sd' => ['Sindhi', 'سنڌي'],
            'so' => ['Somali', 'Soomaali'],
            'st' => ['Southern Sotho', 'Sesotho'],
            'es' => ['Spanish', 'Español'],
            'sq' => ['Albanian', 'Shqip'],
            'sc' => ['Sardinian', 'Sardu'],
            'sr' => ['Serbian', 'Српски'],
            'ss' => ['Swati', 'SiSwati'],
            'su' => ['Sundanese', 'Basa Sunda'],
            'sw' => ['Swahili', 'Kiswahili'],
            'sv' => ['Swedish', 'Svenska'],
            'ty' => ['Tahitian', 'Reo Tahiti'],
            'ta' => ['Tamil', 'தமிழ்'],
            'tt' => ['Tatar', 'Татар'],
            'te' => ['Telugu', 'తెలుగు'],
            'tg' => ['Tajik', 'Тоҷикӣ'],
            'tl' => ['Tagalog', 'Tagalog'],
            'th' => ['Thai', 'ไทย'],
            'ti' => ['Tigrinya', 'ትግርኛ'],
            'to' => ['Tongan', 'lea fakatonga'],
            'tn' => ['Tswana', 'Setswana'],
            'ts' => ['Tsonga', 'Xitsonga'],
            'tk' => ['Turkmen', 'Türkmen'],
            'tr' => ['Turkish', 'Türkçe'],
            'tw' => ['Twi', 'Twi'],
            'ug' => ['Uyghur', 'ئۇيغۇرچە'],
            'uk' => ['Ukrainian', 'Українська'],
            'ur' => ['Urdu', 'اردو'],
            'uz' => ['Uzbek', 'Oʻzbekcha'],
            've' => ['Venda', 'Tshivenḓa'],
            'vi' => ['Vietnamese', 'Tiếng Việt'],
            'vo' => ['Volapük', 'Volapük'],
            'wa' => ['Walloon', 'Walon'],
            'wo' => ['Wolof', 'Wolof'],
            'xh' => ['Xhosa', 'isiXhosa'],
            'yi' => ['Yiddish', 'ייִדיש'],
            'yo' => ['Yoruba', 'Yorùbá'],
            'za' => ['Zhuang', 'Vahcuengh'],
            'zh' => ['Chinese', '中文'],
            'zu' => ['Zulu', 'isiZulu'],
        ];

        uasort($languages, function (array $a, array $b): int {
            return strcasecmp($a[0], $b[0]);
        });

        $sorted = [];
        foreach ($languages as $code => $names) {
            $sorted[$code] = ['en' => $names[0], 'native' => $names[1]];
        }

        return $sorted;
    }

    public static function has(?string $code): bool
    {
        return $code !== null && array_key_exists($code, self::all());
    }

    public static function label(?string $code): string
    {
        $languages = self::all();
        if (! isset($languages[$code])) {
            return $code ?: 'English';
        }

        $language = $languages[$code];

        return $language['native'] === $language['en']
            ? $language['en']
            : $language['native'].' ('.$language['en'].')';
    }

    public static function isRtl(?string $code): bool
    {
        return in_array($code, ['ar', 'dv', 'fa', 'he', 'ps', 'ur', 'yi'], true);
    }

    /**
     * Locales that have a client-portal interface translation.
     * Every other world language is still selectable and falls back to English.
     *
     * @return array<int, string>
     */
    public static function translated(): array
    {
        return ['en', 'zh', 'ar'];
    }
}
