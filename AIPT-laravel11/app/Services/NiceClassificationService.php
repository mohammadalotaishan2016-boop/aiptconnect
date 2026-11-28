<?php

namespace App\Services;

/**
 * Nice Classification Service
 * 
 * International classification of goods and services for trademark registration
 * Based on the Nice Agreement (11th Edition)
 * 
 * SUPPORTS COUNTRY-SPECIFIC VERSIONS
 * 
 * @version 2.0.0
 * @author AIPT System
 */
class NiceClassificationService
{
    /**
     * Get all 45 Nice Classification classes with details
     * 
     * @param int|null $countryId - Country ID (null for international)
     * @param string $language - Language code (en, ar, etc.)
     * @return array
     */
    public static function getAllClasses(?int $countryId = null, string $language = 'en'): array
    {
        // Try to get from database first
        $dbClasses = \App\Models\NiceClassification::active()
            ->forCountry($countryId)
            ->forLanguage($language)
            ->orderBy('class_number')
            ->get();

        if ($dbClasses->isNotEmpty()) {
            $result = [];
            foreach ($dbClasses as $class) {
                $result[$class->class_number] = [
                    'number' => $class->class_number,
                    'type' => $class->class_number <= 34 ? 'goods' : 'services',
                    'title' => $class->title,
                    'description' => $class->description,
                    'keywords' => $class->examples_array,
                    'icon' => $class->icon,
                    'color' => $class->color,
                    'country_id' => $class->country_id,
                    'language' => $class->language,
                    'notes' => $class->notes,
                ];
            }
            return $result;
        }

        // Fallback to hardcoded international version
        return self::getHardcodedClasses();
    }

    /**
     * Get hardcoded international classes (fallback)
     */
    private static function getHardcodedClasses(): array
    {
        return [
            // GOODS (Classes 1-34)
            1 => [
                'number' => 1,
                'type' => 'goods',
                'title' => 'Chemicals',
                'description' => 'Chemicals for use in industry, science and photography, as well as in agriculture, horticulture and forestry; unprocessed artificial resins, unprocessed plastics; fire extinguishing and fire prevention compositions; tempering and soldering preparations; substances for tanning animal skins and hides; adhesives for use in industry; putties and other paste fillers; compost, manures, fertilizers; biological preparations for use in industry and science',
                'keywords' => ['chemical', 'fertilizer', 'adhesive', 'glue', 'acid', 'resin'],
                'icon' => 'fa-flask',
                'color' => '#e74c3c'
            ],
            2 => [
                'number' => 2,
                'type' => 'goods',
                'title' => 'Paints, Varnishes, Lacquers',
                'description' => 'Paints, varnishes, lacquers; preservatives against rust and against deterioration of wood; colorants, dyes; inks for printing, marking and engraving; raw natural resins; metals in foil and powder form for use in painting, decorating, printing and art',
                'keywords' => ['paint', 'varnish', 'dye', 'ink', 'color', 'pigment'],
                'icon' => 'fa-paint-brush',
                'color' => '#9b59b6'
            ],
            3 => [
                'number' => 3,
                'type' => 'goods',
                'title' => 'Cosmetics & Cleaning Products',
                'description' => 'Non-medicated cosmetics and toiletry preparations; non-medicated dentifrices; perfumery, essential oils; bleaching preparations and other substances for laundry use; cleaning, polishing, scouring and abrasive preparations',
                'keywords' => ['cosmetic', 'perfume', 'soap', 'shampoo', 'toothpaste', 'makeup', 'beauty'],
                'icon' => 'fa-spray-can',
                'color' => '#e91e63'
            ],
            4 => [
                'number' => 4,
                'type' => 'goods',
                'title' => 'Lubricants & Fuels',
                'description' => 'Industrial oils and greases, wax; lubricants; dust absorbing, wetting and binding compositions; fuels and illuminants; candles and wicks for lighting',
                'keywords' => ['oil', 'fuel', 'lubricant', 'gas', 'candle', 'wax'],
                'icon' => 'fa-oil-can',
                'color' => '#f39c12'
            ],
            5 => [
                'number' => 5,
                'type' => 'goods',
                'title' => 'Pharmaceuticals',
                'description' => 'Pharmaceuticals, medical and veterinary preparations; sanitary preparations for medical purposes; dietetic food and substances adapted for medical or veterinary use, food for babies; dietary supplements for human beings and animals; plasters, materials for dressings; material for stopping teeth, dental wax; disinfectants; preparations for destroying vermin; fungicides, herbicides',
                'keywords' => ['medicine', 'pharmaceutical', 'drug', 'vitamin', 'supplement', 'bandage'],
                'icon' => 'fa-pills',
                'color' => '#27ae60'
            ],
            6 => [
                'number' => 6,
                'type' => 'goods',
                'title' => 'Metal Goods',
                'description' => 'Common metals and their alloys, ores; metal materials for building and construction; transportable buildings of metal; non-electric cables and wires of common metal; small items of metal hardware; metal containers for storage or transport; safes',
                'keywords' => ['metal', 'steel', 'iron', 'hardware', 'nail', 'screw'],
                'icon' => 'fa-hammer',
                'color' => '#95a5a6'
            ],
            7 => [
                'number' => 7,
                'type' => 'goods',
                'title' => 'Machinery',
                'description' => 'Machines, machine tools, power-operated tools; motors and engines, except for land vehicles; machine coupling and transmission components, except for land vehicles; agricultural implements, other than hand-operated hand tools; incubators for eggs; automatic vending machines',
                'keywords' => ['machine', 'motor', 'engine', 'pump', 'generator', 'tool'],
                'icon' => 'fa-cog',
                'color' => '#34495e'
            ],
            8 => [
                'number' => 8,
                'type' => 'goods',
                'title' => 'Hand Tools',
                'description' => 'Hand tools and implements, hand-operated; cutlery; side arms, except firearms; razors',
                'keywords' => ['tool', 'knife', 'hammer', 'scissors', 'razor', 'cutlery'],
                'icon' => 'fa-tools',
                'color' => '#7f8c8d'
            ],
            9 => [
                'number' => 9,
                'type' => 'goods',
                'title' => 'Electronics & Software',
                'description' => 'Scientific, research, navigation, surveying, photographic, cinematographic, audiovisual, optical, weighing, measuring, signalling, detecting, testing, inspecting, life-saving and teaching apparatus and instruments; apparatus and instruments for conducting, switching, transforming, accumulating, regulating or controlling the distribution or use of electricity; apparatus and instruments for recording, transmitting, reproducing or processing sound, images or data; recorded and downloadable media, computer software, blank digital or analogue recording and storage media',
                'keywords' => ['computer', 'phone', 'software', 'electronic', 'camera', 'mobile'],
                'icon' => 'fa-laptop',
                'color' => '#3498db'
            ],
            10 => [
                'number' => 10,
                'type' => 'goods',
                'title' => 'Medical Apparatus',
                'description' => 'Surgical, medical, dental and veterinary apparatus and instruments; artificial limbs, eyes and teeth; orthopedic articles; suture materials; therapeutic and assistive devices adapted for persons with disabilities; massage apparatus; apparatus, devices and articles for nursing infants; sexual activity apparatus, devices and articles',
                'keywords' => ['medical', 'surgical', 'dental', 'prosthetic', 'implant'],
                'icon' => 'fa-stethoscope',
                'color' => '#1abc9c'
            ],
            11 => [
                'number' => 11,
                'type' => 'goods',
                'title' => 'Lighting & Heating',
                'description' => 'Apparatus and installations for lighting, heating, cooling, steam generating, cooking, drying, ventilating, water supply and sanitary purposes',
                'keywords' => ['lamp', 'light', 'lighting', 'bulb', 'led', 'heater', 'heating', 'air conditioner', 'ac', 'cooling', 'fan', 'ventilation', 'stove', 'oven', 'microwave', 'toaster', 'kettle', 'coffee maker', 'refrigerator', 'fridge', 'freezer', 'dishwasher', 'washer', 'dryer', 'water heater', 'boiler', 'radiator', 'thermostat', 'humidifier', 'dehumidifier', 'air purifier'],
                'icon' => 'fa-lightbulb',
                'color' => '#f1c40f'
            ],
            12 => [
                'number' => 12,
                'type' => 'goods',
                'title' => 'Vehicles',
                'description' => 'Vehicles; apparatus for locomotion by land, air or water',
                'keywords' => ['car', 'vehicle', 'bicycle', 'boat', 'airplane', 'motorcycle'],
                'icon' => 'fa-car',
                'color' => '#e67e22'
            ],
            13 => [
                'number' => 13,
                'type' => 'goods',
                'title' => 'Firearms',
                'description' => 'Firearms; ammunition and projectiles; explosives; fireworks',
                'keywords' => ['gun', 'firearm', 'ammunition', 'explosive', 'fireworks'],
                'icon' => 'fa-crosshairs',
                'color' => '#c0392b'
            ],
            14 => [
                'number' => 14,
                'type' => 'goods',
                'title' => 'Jewelry & Watches',
                'description' => 'Precious metals and their alloys; jewellery, precious and semi-precious stones; horological and chronometric instruments',
                'keywords' => ['jewelry', 'watch', 'ring', 'gold', 'silver', 'diamond'],
                'icon' => 'fa-gem',
                'color' => '#ffd700'
            ],
            15 => [
                'number' => 15,
                'type' => 'goods',
                'title' => 'Musical Instruments',
                'description' => 'Musical instruments; music stands and stands for musical instruments; conductors\' batons',
                'keywords' => ['music', 'instrument', 'guitar', 'piano', 'drum'],
                'icon' => 'fa-music',
                'color' => '#8e44ad'
            ],
            16 => [
                'number' => 16,
                'type' => 'goods',
                'title' => 'Paper & Stationery',
                'description' => 'Paper and cardboard; printed matter; bookbinding material; photographs; stationery and office requisites, except furniture; adhesives for stationery or household purposes; drawing materials and materials for artists; paintbrushes; instructional and teaching materials; plastic sheets, films and bags for wrapping and packaging; printers\' type, printing blocks',
                'keywords' => ['paper', 'book', 'pen', 'notebook', 'stationery', 'cardboard'],
                'icon' => 'fa-book',
                'color' => '#2980b9'
            ],
            17 => [
                'number' => 17,
                'type' => 'goods',
                'title' => 'Rubber & Plastics',
                'description' => 'Unprocessed and semi-processed rubber, gutta-percha, gum, asbestos, mica and substitutes for all these materials; plastics and resins in extruded form for use in manufacture; packing, stopping and insulating materials; flexible pipes, tubes and hoses, not of metal',
                'keywords' => ['rubber', 'plastic', 'insulation', 'hose', 'pipe'],
                'icon' => 'fa-recycle',
                'color' => '#16a085'
            ],
            18 => [
                'number' => 18,
                'type' => 'goods',
                'title' => 'Leather Goods',
                'description' => 'Leather and imitations of leather; animal skins and hides; luggage and carrying bags; umbrellas and parasols; walking sticks; whips, harness and saddlery; collars, leashes and clothing for animals',
                'keywords' => ['leather', 'bag', 'luggage', 'purse', 'wallet', 'umbrella'],
                'icon' => 'fa-briefcase',
                'color' => '#795548'
            ],
            19 => [
                'number' => 19,
                'type' => 'goods',
                'title' => 'Building Materials',
                'description' => 'Materials, not of metal, for building and construction; rigid pipes, not of metal, for building; asphalt, pitch, tar and bitumen; transportable buildings, not of metal; monuments, not of metal',
                'keywords' => ['building', 'construction', 'cement', 'concrete', 'brick'],
                'icon' => 'fa-building',
                'color' => '#607d8b'
            ],
            20 => [
                'number' => 20,
                'type' => 'goods',
                'title' => 'Furniture',
                'description' => 'Furniture, mirrors, picture frames; containers, not of metal, for storage or transport; unworked or semi-worked bone, horn, whalebone or mother-of-pearl; shells; meerschaum; yellow amber',
                'keywords' => ['furniture', 'chair', 'table', 'mirror', 'frame', 'cabinet'],
                'icon' => 'fa-couch',
                'color' => '#5d4037'
            ],
            21 => [
                'number' => 21,
                'type' => 'goods',
                'title' => 'Household Utensils',
                'description' => 'Household or kitchen utensils and containers; cookware and tableware, except forks, knives and spoons; combs and sponges; brushes, except paintbrushes; brush-making materials; articles for cleaning purposes; unworked or semi-worked glass, except building glass; glassware, porcelain and earthenware',
                'keywords' => ['kitchenware', 'glass', 'cup', 'plate', 'bowl', 'brush'],
                'icon' => 'fa-utensils',
                'color' => '#00bcd4'
            ],
            22 => [
                'number' => 22,
                'type' => 'goods',
                'title' => 'Ropes & Textiles',
                'description' => 'Ropes and string; nets; tents and tarpaulins; awnings of textile or synthetic materials; sails; sacks for the transport and storage of materials in bulk; padding, cushioning and stuffing materials, except of paper, cardboard, rubber or plastics; raw fibrous textile materials and substitutes therefor',
                'keywords' => ['rope', 'tent', 'string', 'net', 'sack', 'bag'],
                'icon' => 'fa-campground',
                'color' => '#4caf50'
            ],
            23 => [
                'number' => 23,
                'type' => 'goods',
                'title' => 'Yarns & Threads',
                'description' => 'Yarns and threads for textile use',
                'keywords' => ['yarn', 'thread', 'textile', 'sewing'],
                'icon' => 'fa-scroll',
                'color' => '#ff5722'
            ],
            24 => [
                'number' => 24,
                'type' => 'goods',
                'title' => 'Textiles',
                'description' => 'Textiles and substitutes for textiles; household linen; curtains of textile or plastic',
                'keywords' => ['fabric', 'textile', 'cloth', 'curtain', 'bedding'],
                'icon' => 'fa-cut',
                'color' => '#e91e63'
            ],
            25 => [
                'number' => 25,
                'type' => 'goods',
                'title' => 'Clothing, Footwear, Headgear',
                'description' => 'Clothing, footwear, headgear',
                'keywords' => ['clothing', 'clothes', 'apparel', 'garment', 'shoes', 'footwear', 'boots', 'sandals', 'sneakers', 'shirt', 't-shirt', 'blouse', 'pants', 'trousers', 'jeans', 'shorts', 'skirt', 'dress', 'suit', 'jacket', 'coat', 'sweater', 'hoodie', 'underwear', 'socks', 'hat', 'cap', 'beanie', 'headwear', 'scarf', 'gloves', 'belt', 'tie', 'uniform', 'sportswear'],
                'icon' => 'fa-tshirt',
                'color' => '#9c27b0'
            ],
            26 => [
                'number' => 26,
                'type' => 'goods',
                'title' => 'Lace, Ribbons, Buttons',
                'description' => 'Lace, braid and embroidery, and haberdashery ribbons and bows; buttons, hooks and eyes, pins and needles; artificial flowers; hair decorations; false hair',
                'keywords' => ['button', 'pin', 'needle', 'ribbon', 'lace', 'hair accessory'],
                'icon' => 'fa-star',
                'color' => '#ff9800'
            ],
            27 => [
                'number' => 27,
                'type' => 'goods',
                'title' => 'Floor Coverings',
                'description' => 'Carpets, rugs, mats and matting, linoleum and other materials for covering existing floors; wall hangings, not of textile',
                'keywords' => ['carpet', 'rug', 'mat', 'floor', 'covering'],
                'icon' => 'fa-border-all',
                'color' => '#795548'
            ],
            28 => [
                'number' => 28,
                'type' => 'goods',
                'title' => 'Games & Sporting Goods',
                'description' => 'Games, toys and playthings; video game apparatus; gymnastic and sporting articles; decorations for Christmas trees',
                'keywords' => ['toy', 'game', 'sport', 'ball', 'doll', 'puzzle'],
                'icon' => 'fa-gamepad',
                'color' => '#ff5252'
            ],
            29 => [
                'number' => 29,
                'type' => 'goods',
                'title' => 'Meat, Fish, Poultry',
                'description' => 'Meat, fish, poultry and game; meat extracts; preserved, frozen, dried and cooked fruits and vegetables; jellies, jams, compotes; eggs; milk, cheese, butter, yogurt and other milk products; oils and fats for food',
                'keywords' => ['meat', 'fish', 'poultry', 'chicken', 'beef', 'pork', 'seafood', 'salmon', 'tuna', 'dairy', 'milk', 'cheese', 'butter', 'yogurt', 'egg', 'vegetable', 'fruit', 'jam', 'jelly', 'oil', 'preserved food', 'frozen food'],
                'icon' => 'fa-drumstick-bite',
                'color' => '#d32f2f'
            ],
            30 => [
                'number' => 30,
                'type' => 'goods',
                'title' => 'Coffee, Tea, Pastry',
                'description' => 'Coffee, tea, cocoa and substitutes therefor; rice, pasta and noodles; tapioca and sago; flour and preparations made from cereals; bread, pastries and confectionery; chocolate; ice cream, sorbets and other edible ices; sugar, honey, treacle; yeast, baking-powder; salt, seasonings, spices, preserved herbs; vinegar, sauces and other condiments; ice (frozen water)',
                'keywords' => ['coffee', 'tea', 'bread', 'cake', 'chocolate', 'sugar', 'sandwich', 'hamburger', 'burger', 'pizza', 'pasta', 'rice', 'noodles', 'flour', 'cereal', 'biscuit', 'cookie', 'pastry', 'ice cream', 'honey', 'spice', 'sauce', 'condiment', 'salt', 'pepper'],
                'icon' => 'fa-coffee',
                'color' => '#8d6e63'
            ],
            31 => [
                'number' => 31,
                'type' => 'goods',
                'title' => 'Agricultural Products',
                'description' => 'Raw and unprocessed agricultural, aquacultural, horticultural and forestry products; raw and unprocessed grains and seeds; fresh fruits and vegetables, fresh herbs; natural plants and flowers; bulbs, seedlings and seeds for planting; live animals; foodstuffs and beverages for animals; malt',
                'keywords' => ['agriculture', 'fruit', 'vegetable', 'seed', 'plant', 'flower'],
                'icon' => 'fa-seedling',
                'color' => '#689f38'
            ],
            32 => [
                'number' => 32,
                'type' => 'goods',
                'title' => 'Beers & Non-Alcoholic Beverages',
                'description' => 'Beers; non-alcoholic beverages; mineral and aerated waters; fruit beverages and fruit juices; syrups and other preparations for making non-alcoholic beverages',
                'keywords' => ['beer', 'juice', 'water', 'soda', 'beverage', 'drink'],
                'icon' => 'fa-glass-whiskey',
                'color' => '#fbc02d'
            ],
            33 => [
                'number' => 33,
                'type' => 'goods',
                'title' => 'Alcoholic Beverages',
                'description' => 'Alcoholic beverages, except beers; alcoholic preparations for making beverages',
                'keywords' => ['wine', 'alcohol', 'spirits', 'liquor', 'vodka', 'whiskey'],
                'icon' => 'fa-wine-bottle',
                'color' => '#c62828'
            ],
            34 => [
                'number' => 34,
                'type' => 'goods',
                'title' => 'Tobacco Products',
                'description' => 'Tobacco and tobacco substitutes; cigarettes and cigars; electronic cigarettes and oral vaporizers for smokers; smokers\' articles; matches',
                'keywords' => ['tobacco', 'cigarette', 'cigar', 'smoking', 'match'],
                'icon' => 'fa-smoking',
                'color' => '#6d4c41'
            ],
            
            // SERVICES (Classes 35-45)
            35 => [
                'number' => 35,
                'type' => 'services',
                'title' => 'Advertising & Business',
                'description' => 'Advertising; business management, organization and administration; office functions',
                'keywords' => ['advertising', 'marketing', 'business', 'retail', 'management'],
                'icon' => 'fa-ad',
                'color' => '#1565c0'
            ],
            36 => [
                'number' => 36,
                'type' => 'services',
                'title' => 'Insurance & Financial',
                'description' => 'Financial, monetary and banking services; insurance services; real estate affairs',
                'keywords' => ['insurance', 'financial', 'banking', 'real estate', 'investment'],
                'icon' => 'fa-dollar-sign',
                'color' => '#2e7d32'
            ],
            37 => [
                'number' => 37,
                'type' => 'services',
                'title' => 'Construction & Repair',
                'description' => 'Building construction; repair; installation services',
                'keywords' => ['construction', 'repair', 'installation', 'building', 'maintenance'],
                'icon' => 'fa-hard-hat',
                'color' => '#f57c00'
            ],
            38 => [
                'number' => 38,
                'type' => 'services',
                'title' => 'Telecommunications',
                'description' => 'Telecommunications services',
                'keywords' => ['telecommunications', 'internet', 'broadcasting', 'communication'],
                'icon' => 'fa-broadcast-tower',
                'color' => '#0277bd'
            ],
            39 => [
                'number' => 39,
                'type' => 'services',
                'title' => 'Transportation & Storage',
                'description' => 'Transport; packaging and storage of goods; travel arrangement',
                'keywords' => ['transport', 'delivery', 'shipping', 'logistics', 'travel'],
                'icon' => 'fa-truck',
                'color' => '#5d4037'
            ],
            40 => [
                'number' => 40,
                'type' => 'services',
                'title' => 'Treatment of Materials',
                'description' => 'Treatment of materials; recycling of waste and trash; air purification and treatment of water; printing services; food and drink preservation',
                'keywords' => ['manufacturing', 'printing', 'recycling', 'treatment'],
                'icon' => 'fa-industry',
                'color' => '#455a64'
            ],
            41 => [
                'number' => 41,
                'type' => 'services',
                'title' => 'Education & Entertainment',
                'description' => 'Education; providing of training; entertainment; sporting and cultural activities',
                'keywords' => ['education', 'training', 'entertainment', 'sports', 'cultural'],
                'icon' => 'fa-graduation-cap',
                'color' => '#6a1b9a'
            ],
            42 => [
                'number' => 42,
                'type' => 'services',
                'title' => 'Scientific & Technological Services',
                'description' => 'Scientific and technological services and research and design relating thereto; industrial analysis, industrial research and industrial design services; quality control and authentication services; design and development of computer hardware and software',
                'keywords' => ['technology', 'software', 'research', 'design', 'IT', 'development'],
                'icon' => 'fa-flask',
                'color' => '#0097a7'
            ],
            43 => [
                'number' => 43,
                'type' => 'services',
                'title' => 'Food Services',
                'description' => 'Services for providing food and drink; temporary accommodation',
                'keywords' => ['restaurant', 'hotel', 'catering', 'cafe', 'bar', 'accommodation', 'fast food', 'food service', 'dining', 'cafeteria', 'buffet', 'takeaway', 'delivery', 'food truck', 'snack bar', 'inn', 'motel', 'lodging'],
                'icon' => 'fa-concierge-bell',
                'color' => '#f44336'
            ],
            44 => [
                'number' => 44,
                'type' => 'services',
                'title' => 'Medical & Beauty Services',
                'description' => 'Medical services; veterinary services; hygienic and beauty care for human beings or animals; agriculture, aquaculture, horticulture and forestry services',
                'keywords' => ['medical', 'health', 'healthcare', 'hospital', 'clinic', 'doctor', 'physician', 'surgery', 'therapy', 'nursing', 'dentistry', 'dental', 'veterinary', 'vet', 'beauty', 'salon', 'spa', 'hairdressing', 'hair styling', 'hair', 'haircut', 'hairstyling', 'barber', 'barbershop', 'beauty salon', 'beauty parlor', 'cosmetology', 'manicure', 'pedicure', 'massage', 'facial', 'skincare', 'cosmetic treatment', 'makeup', 'tattooing', 'piercing', 'agriculture', 'horticulture', 'gardening', 'landscaping', 'farming'],
                'icon' => 'fa-heartbeat',
                'color' => '#e91e63'
            ],
            45 => [
                'number' => 45,
                'type' => 'services',
                'title' => 'Legal & Security Services',
                'description' => 'Legal services; security services for the physical protection of tangible property and individuals; personal and social services rendered by others to meet the needs of individuals',
                'keywords' => ['legal', 'security', 'protection', 'law', 'attorney'],
                'icon' => 'fa-gavel',
                'color' => '#37474f'
            ],
        ];
    }

    /**
     * Get a specific class by number
     * 
     * @param int $classNumber
     * @param int|null $countryId
     * @param string $language
     * @return array|null
     */
    public static function getClass(int $classNumber, ?int $countryId = null, string $language = 'en'): ?array
    {
        $classes = self::getAllClasses($countryId, $language);
        return $classes[$classNumber] ?? null;
    }

    /**
     * Get all goods classes (1-34)
     */
    public static function getGoodsClasses(?int $countryId = null, string $language = 'en'): array
    {
        return array_filter(self::getAllClasses($countryId, $language), function($class) {
            return $class['type'] === 'goods';
        });
    }

    /**
     * Get all services classes (35-45)
     */
    public static function getServicesClasses(?int $countryId = null, string $language = 'en'): array
    {
        return array_filter(self::getAllClasses($countryId, $language), function($class) {
            return $class['type'] === 'services';
        });
    }

    /**
     * Search classes by keyword
     * 
     * @param string $keyword
     * @param int|null $countryId
     * @param string $language
     * @return array
     */
    public static function searchClasses(string $keyword, ?int $countryId = null, string $language = 'en'): array
    {
        $keyword = strtolower($keyword);
        $results = [];
        $foundClasses = [];

        // STEP 1: Search in class metadata (title, description, keywords)
        foreach (self::getAllClasses($countryId, $language) as $class) {
            // Search in title, description, and keywords
            $searchText = strtolower($class['title'] . ' ' . $class['description'] . ' ' . implode(' ', $class['keywords']));
            
            if (strpos($searchText, $keyword) !== false) {
                $results[] = $class;
                $foundClasses[$class['number']] = true;
            }
        }

        // STEP 2: COUNTRY-SPECIFIC PRODUCTS DATABASE SEARCH 🎯
        // Search local products database filtered by country
        // This finds classes even if keyword is not in hardcoded class metadata
        $productClasses = self::searchProductsForClasses($keyword, $countryId, $language);
        
        foreach ($productClasses as $classNumber) {
            // Add class if not already found
            if (!isset($foundClasses[$classNumber])) {
                foreach (self::getAllClasses($countryId, $language) as $class) {
                    if ($class['number'] == $classNumber) {
                        $results[] = $class;
                        $foundClasses[$classNumber] = true;
                        break;
                    }
                }
            }
        }

        // STEP 3: WIPO INTERNATIONAL SEARCH 🌐 (if still no results)
        // Search WIPO's international Nice Classification database
        // This provides the most comprehensive, official classification data
        if (empty($results)) {
            \Log::info("No local results found for '{$keyword}', searching WIPO API...");
            
            try {
                $wipoResults = \App\Services\WipoApiService::searchProducts($keyword, $language);
                
                foreach ($wipoResults as $wipoClass) {
                    $classNumber = $wipoClass['class'];
                    
                    if (!isset($foundClasses[$classNumber])) {
                        // Find matching class in our system
                        foreach (self::getAllClasses(null, $language) as $class) {
                            if ($class['number'] == $classNumber) {
                                // Add WIPO source indicator
                                $class['wipo_result'] = true;
                                $class['wipo_product'] = $wipoClass['product_name'] ?? $keyword;
                                $results[] = $class;
                                $foundClasses[$classNumber] = true;
                                break;
                            }
                        }
                    }
                }
                
                if (!empty($wipoResults)) {
                    \Log::info("WIPO API found " . count($wipoResults) . " results for '{$keyword}'");
                }
                
            } catch (\Exception $e) {
                \Log::warning("WIPO API search failed: " . $e->getMessage());
            }
        }

        return $results;
    }
    
    /**
     * Search products database to find which classes contain products matching the keyword
     * This is the INTELLIGENT DYNAMIC part - searches actual product names
     *
     * @param string $keyword
     * @param int|null $countryId
     * @param string $language
     * @return array Array of class numbers
     */
    private static function searchProductsForClasses(string $keyword, ?int $countryId = null, string $language = 'en'): array
    {
        try {
            $query = \DB::table('products_recognisers');
            
            // Filter by country if specified
            if ($countryId) {
                $query->where(function($q) use ($countryId) {
                    $q->where('country_id', $countryId)
                      ->orWhereNull('country_id'); // Include international products
                });
            }
            
            // Search in product names based on language
            if ($language === 'ar') {
                $query->where('ar_name', 'LIKE', "%{$keyword}%");
            } else {
                $query->where('en_name', 'LIKE', "%{$keyword}%");
            }
            
            // Get distinct class numbers
            $classes = $query->distinct()
                            ->pluck('class')
                            ->toArray();
            
            // FUZZY SEARCH: If no exact matches, try word-level matching
            if (empty($classes)) {
                $classes = self::fuzzySearchProductsForClasses($keyword, $countryId, $language);
            }
            
            return $classes;
            
        } catch (\Exception $e) {
            \Log::warning('Nice Classification product search failed: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Fuzzy search in products database - matches individual words
     * Handles multi-word searches and typos
     *
     * @param string $keyword
     * @param int|null $countryId
     * @param string $language
     * @return array Array of class numbers
     */
    private static function fuzzySearchProductsForClasses(string $keyword, ?int $countryId = null, string $language = 'en'): array
    {
        try {
            $keywords = explode(' ', strtolower(trim($keyword)));
            $classes = [];
            
            foreach ($keywords as $word) {
                if (strlen($word) < 3) continue; // Skip short words
                
                $query = \DB::table('products_recognisers');
                
                // Filter by country if specified
                if ($countryId) {
                    $query->where(function($q) use ($countryId) {
                        $q->where('country_id', $countryId)
                          ->orWhereNull('country_id');
                    });
                }
                
                // Search in product names based on language
                if ($language === 'ar') {
                    $query->where('ar_name', 'LIKE', "%{$word}%");
                } else {
                    // Word boundary matching for English
                    $query->where(function($q) use ($word) {
                        $q->where('en_name', 'LIKE', "% {$word} %")
                          ->orWhere('en_name', 'LIKE', "{$word} %")
                          ->orWhere('en_name', 'LIKE', "% {$word}")
                          ->orWhere('en_name', 'LIKE', "% {$word},%") // After comma
                          ->orWhere('en_name', 'LIKE', "% {$word};%") // After semicolon
                          ->orWhere('en_name', '=', "{$word}"); // Exact match
                    });
                }
                
                // Get distinct class numbers
                $foundClasses = $query->distinct()
                                     ->pluck('class')
                                     ->toArray();
                
                $classes = array_merge($classes, $foundClasses);
            }
            
            return array_unique($classes);
            
        } catch (\Exception $e) {
            \Log::warning('Nice Classification fuzzy search failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get class suggestions for a product name
     * 
     * @param string $productName
     * @param int|null $countryId
     * @param string $language
     * @return array
     */
    public static function suggestClassForProduct(string $productName, ?int $countryId = null, string $language = 'en'): array
    {
        $productName = strtolower(trim($productName));
        $suggestions = [];

        // STEP 1: Check class metadata (keywords, title)
        foreach (self::getAllClasses($countryId, $language) as $class) {
            $score = 0;
            
            // Check keywords
            foreach ($class['keywords'] as $keyword) {
                if (strpos($productName, strtolower($keyword)) !== false) {
                    $score += 10;
                }
            }
            
            // Check title
            if (strpos($productName, strtolower($class['title'])) !== false) {
                $score += 5;
            }
            
            if ($score > 0) {
                $suggestions[] = array_merge($class, ['score' => $score]);
            }
        }

        // STEP 2: INTELLIGENT SEARCH - Check actual products database
        // This finds classes even if product name is not in hardcoded keywords
        $productClasses = self::searchProductsForClasses($productName, $countryId, $language);
        
        foreach ($productClasses as $classNumber) {
            // Check if this class is already in suggestions
            $found = false;
            foreach ($suggestions as &$suggestion) {
                if ($suggestion['number'] == $classNumber) {
                    // Boost score for database match
                    $suggestion['score'] += 20;
                    $found = true;
                    break;
                }
            }
            
            // If not in suggestions, add it with high score
            if (!$found) {
                foreach (self::getAllClasses($countryId, $language) as $class) {
                    if ($class['number'] == $classNumber) {
                        $suggestions[] = array_merge($class, ['score' => 15]);
                        break;
                    }
                }
            }
        }

        // Sort by score
        usort($suggestions, function($a, $b) {
            return $b['score'] <=> $a['score'];
        });

        return array_slice($suggestions, 0, 5);
    }

    /**
     * Get statistics about classes
     */
    public static function getStatistics(?int $countryId = null, string $language = 'en'): array
    {
        $classes = self::getAllClasses($countryId, $language);
        
        return [
            'total_classes' => count($classes),
            'goods_classes' => count(self::getGoodsClasses($countryId, $language)),
            'services_classes' => count(self::getServicesClasses($countryId, $language)),
            'goods_range' => '1-34',
            'services_range' => '35-45',
            'country_id' => $countryId,
            'language' => $language,
        ];
    }

    /**
     * Get all countries that have Nice Classification data
     * 
     * @return array
     */
    public static function getAvailableCountries(): array
    {
        $countries = \App\Models\NiceClassification::select('country_id')
            ->with('country')
            ->distinct()
            ->whereNotNull('country_id')
            ->get()
            ->pluck('country')
            ->filter()
            ->unique('id')
            ->values();

        $result = [[
            'id' => null,
            'name' => 'International (Default)',
            'code' => 'INT',
        ]];

        foreach ($countries as $country) {
            $result[] = [
                'id' => $country->id,
                'name' => $country->name,
                'code' => $country->code ?? '',
            ];
        }

        return $result;
    }

    /**
     * Get available languages for a country
     * 
     * @param int|null $countryId
     * @return array
     */
    public static function getAvailableLanguages(?int $countryId = null): array
    {
        $languages = \App\Models\NiceClassification::select('language')
            ->forCountry($countryId)
            ->distinct()
            ->pluck('language')
            ->toArray();

        if (empty($languages)) {
            return ['en']; // Default
        }

        return $languages;
    }

    /**
     * Process bulk product search from Excel file
     * 
     * @param string $filePath - Path to uploaded Excel file
     * @param int|null $countryId - Country ID
     * @param string $language - Language code
     * @return array - Results with product names and suggested classes
     */
    public static function processBulkSearch(string $filePath, ?int $countryId = null, string $language = 'en'): array
    {
        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            $highestRow = $worksheet->getHighestRow();
            
            $results = [];
            $processedCount = 0;
            $skippedCount = 0;
            
            // Start from row 2 to skip header
            for ($row = 2; $row <= $highestRow; $row++) {
                $productName = $worksheet->getCell('A' . $row)->getValue();
                
                // Skip empty rows
                if (empty($productName) || trim($productName) == '') {
                    $skippedCount++;
                    continue;
                }
                
                $productName = trim($productName);
                $processedCount++;
                
                // Get class suggestions for this product
                $suggestions = self::suggestClassForProduct($productName, $countryId, $language);
                
                $results[] = [
                    'row_number' => $row,
                    'product_name' => $productName,
                    'suggestions' => $suggestions,
                    'suggested_count' => count($suggestions),
                    'top_suggestion' => !empty($suggestions) ? $suggestions[0] : null,
                ];
            }
            
            return [
                'success' => true,
                'total_rows' => $highestRow - 1, // Excluding header
                'processed' => $processedCount,
                'skipped' => $skippedCount,
                'results' => $results,
                'country_id' => $countryId,
                'language' => $language,
            ];
            
        } catch (\Exception $e) {
            \Log::error('Bulk search Excel processing error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Error processing Excel file: ' . $e->getMessage(),
                'results' => [],
            ];
        }
    }

    /**
     * Create sample Excel template for bulk search
     * 
     * @return \PhpOffice\PhpSpreadsheet\Spreadsheet
     */
    public static function createSampleTemplate()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Set header
        $sheet->setCellValue('A1', 'Product Name');
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->getStyle('A1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('4472C4');
        $sheet->getStyle('A1')->getFont()->getColor()->setRGB('FFFFFF');
        
        // Add sample data
        $sampleProducts = [
            'Mobile Phone',
            'Coffee Maker',
            'T-Shirt',
            'Laptop Computer',
            'Restaurant Services',
            'Legal Consultation',
            'Perfume',
            'Running Shoes',
            'Software Application',
            'Chocolate Bar',
        ];
        
        $row = 2;
        foreach ($sampleProducts as $product) {
            $sheet->setCellValue('A' . $row, $product);
            $row++;
        }
        
        // Auto-size column
        $sheet->getColumnDimension('A')->setAutoSize(true);
        
        // Add instructions in a comment
        $sheet->getComment('A1')->getText()->createTextRun(
            "Instructions:\n" .
            "1. Enter one product name per row in column A\n" .
            "2. Start from row 2 (row 1 is the header)\n" .
            "3. Leave no empty rows between products\n" .
            "4. Save and upload the file"
        );
        
        return $spreadsheet;
    }
}


