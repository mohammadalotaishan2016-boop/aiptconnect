<?php

namespace App\Services;

/**
 * Enhanced Synonym Service
 * 
 * Provides comprehensive synonym matching for product search
 * Supports both English and Arabic synonyms
 */
class SynonymService
{
    private static $englishSynonyms = [
        // Clothing & Accessories
        'cap' => ['hat', 'headwear', 'headgear', 'beanie', 'cap', 'baseball cap', 'snapback'],
        'hat' => ['cap', 'headwear', 'headgear', 'beanie', 'baseball cap', 'snapback', 'fedora'],
        'shirt' => ['blouse', 'top', 't-shirt', 'polo', 'dress shirt'],
        'pants' => ['trousers', 'slacks', 'jeans', 'bottoms'],
        'shoes' => ['footwear', 'sneakers', 'boots', 'sandals', 'slippers'],
        'bag' => ['purse', 'handbag', 'tote', 'backpack', 'sack'],
        
        // Tools & Instruments
        'hammer' => ['mallet', 'tool', 'striker'],
        'knife' => ['blade', 'cutting tool', 'cutter', 'dagger'],
        'scissors' => ['shears', 'cutters', 'clippers'],
        'screwdriver' => ['driver', 'tool', 'screw tool'],
        'wrench' => ['spanner', 'tool', 'grip'],
        'drill' => ['boring tool', 'perforator', 'auger'],
        
        // Electronics
        'phone' => ['mobile', 'cell phone', 'smartphone', 'telephone'],
        'computer' => ['pc', 'laptop', 'desktop', 'machine'],
        'camera' => ['photographic device', 'cam', 'recorder'],
        'speaker' => ['audio device', 'sound system', 'amplifier'],
        
        // Food & Beverages
        'coffee' => ['java', 'espresso', 'latte', 'cappuccino', 'brew'],
        'tea' => ['infusion', 'brew', 'herbal tea'],
        'bread' => ['loaf', 'baked goods', 'pastry'],
        'milk' => ['dairy', 'cream', 'lactose'],
        
        // Beauty & Personal Care
        'shampoo' => ['hair wash', 'hair cleaner', 'hair care'],
        'soap' => ['cleanser', 'detergent', 'wash'],
        'perfume' => ['fragrance', 'scent', 'cologne', 'eau de toilette'],
        'lotion' => ['cream', 'moisturizer', 'balm'],
        
        // Sports & Recreation
        'ball' => ['sphere', 'orb', 'round object'],
        'bike' => ['bicycle', 'cycle', 'two-wheeler'],
        'car' => ['automobile', 'vehicle', 'auto'],
        'boat' => ['vessel', 'ship', 'watercraft'],
        
        // Office & Stationery
        'pen' => ['writing instrument', 'ballpoint', 'ink pen'],
        'paper' => ['sheet', 'document', 'stationery'],
        'book' => ['publication', 'tome', 'volume'],
        'chair' => ['seat', 'furniture', 'stool'],
        
        // Medical & Health
        'medicine' => ['medication', 'drug', 'pharmaceutical'],
        'bandage' => ['dressing', 'wrap', 'gauze'],
        'thermometer' => ['temperature gauge', 'fever detector'],
        'syringe' => ['injection', 'needle', 'dart'],
        
        // Home & Garden
        'lamp' => ['light', 'illumination', 'fixture'],
        'table' => ['surface', 'furniture', 'desk'],
        'bed' => ['sleeping surface', 'mattress', 'cot'],
        'door' => ['entrance', 'gate', 'portal'],
        
        // General terms
        'container' => ['box', 'case', 'holder', 'receptacle'],
        'cover' => ['lid', 'cap', 'top', 'protection'],
        'handle' => ['grip', 'hold', 'knob'],
        'button' => ['switch', 'control', 'key'],
    ];

    private static $arabicSynonyms = [
        // Clothing & Accessories
        'قبعة' => ['كاب', 'غطاء الرأس', 'طاقية'],
        'كاب' => ['قبعة', 'غطاء الرأس', 'طاقية'],
        'قميص' => ['بلوزة', 'تي شيرت', 'قميص'],
        'بنطلون' => ['سراويل', 'جينز', 'سروال'],
        'حذاء' => ['أحذية', 'نعال', 'جزم'],
        'حقيبة' => ['محفظة', 'شنطة', 'كيس'],
        
        // Tools & Instruments
        'مطرقة' => ['مطرقة', 'أداة', 'مضرب'],
        'سكين' => ['شفرة', 'أداة قطع', 'خنجر'],
        'مقص' => ['مقصات', 'قاطعات', 'مشذب'],
        'مفك' => ['أداة', 'مفك براغي'],
        'مفتاح' => ['مفتاح ربط', 'أداة', 'قبضة'],
        'مثقاب' => ['أداة حفر', 'مثقاب', 'مثقاب'],
        
        // Electronics
        'هاتف' => ['موبايل', 'خلوي', 'هاتف ذكي'],
        'كمبيوتر' => ['حاسوب', 'لابتوب', 'سطح المكتب'],
        'كاميرا' => ['جهاز تصوير', 'كام', 'مسجل'],
        'مكبر صوت' => ['جهاز صوتي', 'نظام صوت', 'مضخم'],
        
        // Food & Beverages
        'قهوة' => ['جافا', 'إسبرسو', 'لاتيه', 'كابتشينو'],
        'شاي' => ['نقع', 'شاي عشبي'],
        'خبز' => ['رغيف', 'مخبوزات', 'معجنات'],
        'حليب' => ['ألبان', 'كريمة', 'لاكتوز'],
        
        // Beauty & Personal Care
        'شامبو' => ['غسول شعر', 'منظف شعر', 'عناية بالشعر'],
        'صابون' => ['منظف', 'مطهر', 'غسول'],
        'عطر' => ['رائحة', 'عطر', 'كولونيا'],
        'كريم' => ['مرطب', 'بلسم', 'دهان'],
    ];

    /**
     * Get synonyms for a given term
     */
    public static function getSynonyms(string $term, string $language = 'en'): array
    {
        $term = strtolower(trim($term));
        
        if ($language === 'ar') {
            return self::getArabicSynonyms($term);
        }
        
        return self::getEnglishSynonyms($term);
    }

    /**
     * Get English synonyms
     */
    private static function getEnglishSynonyms(string $term): array
    {
        // Direct match
        if (isset(self::$englishSynonyms[$term])) {
            return self::$englishSynonyms[$term];
        }

        // Partial match - check if term contains any keyword
        $synonyms = [];
        foreach (self::$englishSynonyms as $keyword => $syns) {
            if (str_contains($term, $keyword)) {
                $synonyms = array_merge($synonyms, $syns);
            }
        }

        // Reverse match - check if any keyword is contained in term
        foreach (self::$englishSynonyms as $keyword => $syns) {
            if (str_contains($keyword, $term)) {
                $synonyms = array_merge($synonyms, $syns);
            }
        }

        return array_unique($synonyms);
    }

    /**
     * Get Arabic synonyms
     */
    private static function getArabicSynonyms(string $term): array
    {
        // Direct match
        if (isset(self::$arabicSynonyms[$term])) {
            return self::$arabicSynonyms[$term];
        }

        // Partial match
        $synonyms = [];
        foreach (self::$arabicSynonyms as $keyword => $syns) {
            if (str_contains($term, $keyword)) {
                $synonyms = array_merge($synonyms, $syns);
            }
        }

        return array_unique($synonyms);
    }

    /**
     * Check if two terms are synonyms
     */
    public static function areSynonyms(string $term1, string $term2, string $language = 'en'): bool
    {
        $synonyms = self::getSynonyms($term1, $language);
        return in_array(strtolower($term2), array_map('strtolower', $synonyms));
    }

    /**
     * Get all available synonym groups
     */
    public static function getAllSynonymGroups(string $language = 'en'): array
    {
        return $language === 'ar' ? self::$arabicSynonyms : self::$englishSynonyms;
    }
}

