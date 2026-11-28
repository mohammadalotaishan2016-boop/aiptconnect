<?php

namespace Modules\POA\Tests\Unit;

use Modules\POA\Services\POAEnglishArabicTransliterator;
use PHPUnit\Framework\TestCase;

class POAEnglishArabicTransliteratorTest extends TestCase
{
    public function test_transliterates_company_name_like_legalized_poa(): void
    {
        $t = new POAEnglishArabicTransliterator();

        $this->assertSame(
            'اهل السراء جروب فور تريدنج',
            $t->transliterate('Ahal Al-Sara Group for Trading')
        );
    }

    public function test_uses_translation_team_spellings(): void
    {
        $t = new POAEnglishArabicTransliterator();

        $this->assertSame('سعودي ناشيونال بنك', $t->transliterate('Saudi National Bank'));
        $this->assertSame('إيستمان', $t->transliterate('Eastman'));
        $this->assertSame('أوتو', $t->transliterate('Auto'));
        $this->assertSame('سكيوريتي', $t->transliterate('Security'));
        $this->assertSame('نانان', $t->transliterate("Nan'an"));
        $this->assertSame('الصين', $t->transliterate('China'));
        $this->assertSame('الصين', $t->transliterate('CHINA'));
        $this->assertSame('تشاينا', $t->transliterate('china'));
        $this->assertSame('هونج كونج', $t->transliterate('Hong Kong'));
        $this->assertSame('المملكة المتحدة', $t->transliterate('United Kingdom'));
        $this->assertSame('جمهورية الصين الشعبية', $t->transliterate("PEOPLE'S REPUBLIC OF CHINA"));
        $this->assertSame('المانيا', $t->transliterate('Germany'));
        $this->assertSame('رئيس مجلس الادارة', $t->transliterate('Chairman'));
        $this->assertSame('(المدير العام)', $t->transliterate('President'));
        $this->assertSame('كو.، ليمتد.', $t->transliterate('CO.,LTD.'));
        $this->assertSame('كو.،', $t->transliterate('Co.,'));
        $this->assertSame('ليمتد.', $t->transliterate('Ltd.'));
        $this->assertSame('بيلدنج', $t->transliterate('Building'));
        $this->assertSame('انفستمنت', $t->transliterate('Investment'));
        $this->assertSame('لاجيدج', $t->transliterate('Luggage'));
        $this->assertSame('لاجيج', $t->transliterate('luggage'));
        $this->assertSame('بارتنرز', $t->transliterate('Partners'));
        $this->assertSame('اكسينج\'جوو', $t->transliterate('Xing’guo'));
    }

    public function test_dictionary_words(): void
    {
        $t = new POAEnglishArabicTransliterator();

        $this->assertSame('زوو', $t->transliterate('zoo'));
        $this->assertSame('تري', $t->transliterate('try'));
        $this->assertSame('ليميتيشن', $t->transliterate('limitation'));
        $this->assertSame('ليمتد', $t->transliterate('Limited'));
    }

    public function test_spells_silent_e_and_arabic_names(): void
    {
        $t = new POAEnglishArabicTransliterator();

        $this->assertSame('كلوزد', $t->transliterate('Closed'));
        $this->assertSame('كلوز', $t->transliterate('close'));
        $this->assertSame('يوز', $t->transliterate('use'));
        $this->assertSame('يوزد', $t->transliterate('used'));
        $this->assertSame('علي', $t->transliterate('Ali'));
        $this->assertSame('العلي', $t->transliterate('Al-Ali'));
        $this->assertSame('احمد', $t->transliterate('Ahmed'));
        $this->assertSame('محمد', $t->transliterate('Mohammed'));
        $this->assertSame('خالد', $t->transliterate('Khalid'));
        $this->assertSame('عبدالله', $t->transliterate('Abdullah'));
        $this->assertSame('هاوس', $t->transliterate('house'));
        $this->assertSame('نامد', $t->transliterate('named'));
        $this->assertSame('بليز', $t->transliterate('please'));
    }

    public function test_keeps_arabic_text(): void
    {
        $t = new POAEnglishArabicTransliterator();

        $this->assertSame('شركة الأهل', $t->transliterate('شركة الأهل'));
    }

    public function test_spells_turkish_applicant_and_ignores_latin_arabic_field(): void
    {
        $t = new POAEnglishArabicTransliterator();
        $name = "'GALATAPORT İSTANBUL LİMAN İŞLETMECİLİĞİ VE YATIRIMLARI ANONİM ŞİRKETİ'";

        $spelled = $t->spellApplicant('fd', $name);

        $this->assertSame(
            'جالاتابورت إسطنبول ليمان يشليتميكيليغي في ياتيريملاري أنونيم سيركيتي',
            $spelled
        );
        $this->assertSame(0, preg_match('/\p{Latin}/u', $spelled));
        $this->assertSame('شركة الأهل', $t->spellApplicant('شركة الأهل', 'Other Ltd'));
    }
}
