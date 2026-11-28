<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\NiceClassification;
use App\Models\Country;

/**
 * Nice Classification Seeder
 * 
 * Seeds country-specific Nice Classification data
 * This demonstrates how each country can have its own version
 */
class NiceClassificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Get Saudi Arabia country
        $saudiArabia = Country::where('name', 'Saudi Arabia')->first();
        
        if (!$saudiArabia) {
            $this->command->warn('Saudi Arabia not found in countries table. Skipping Saudi-specific data.');
        }

        // Example: Saudi Arabia specific version of Class 25 (Clothing)
        // In Saudi Arabia, there might be specific considerations for traditional clothing
        if ($saudiArabia) {
            NiceClassification::create([
                'country_id' => $saudiArabia->id,
                'class_number' => 25,
                'language' => 'en',
                'title' => 'Clothing, Footwear, Headgear',
                'description' => 'Clothing, footwear, headgear. This class includes traditional Saudi garments such as thobes, abayas, ghutras, and other regional clothing items.',
                'examples' => 'thobe,abaya,ghutra,igal,bisht,traditional clothing,clothing,shoes,hat,cap,dress,shirt,pants,footwear,sandals',
                'icon' => 'fa-tshirt',
                'color' => '#9c27b0',
                'is_active' => true,
                'notes' => 'Saudi version includes traditional garments specific to the region',
            ]);

            // Arabic version
            NiceClassification::create([
                'country_id' => $saudiArabia->id,
                'class_number' => 25,
                'language' => 'ar',
                'title' => 'ملابس، أحذية، أغطية رأس',
                'description' => 'ملابس، أحذية، أغطية رأس. يشمل هذا الصنف الملابس التقليدية السعودية مثل الثوب، العباءة، الغترة، وغيرها من الملابس الإقليمية.',
                'examples' => 'ثوب,عباءة,غترة,عقال,بشت,ملابس تقليدية,ملابس,أحذية,قبعة,فستان,قميص,بنطال',
                'icon' => 'fa-tshirt',
                'color' => '#9c27b0',
                'is_active' => true,
                'notes' => 'النسخة السعودية تشمل الملابس التقليدية الخاصة بالمنطقة',
            ]);

            // Class 30 - Coffee & Food (Saudi-specific)
            NiceClassification::create([
                'country_id' => $saudiArabia->id,
                'class_number' => 30,
                'language' => 'en',
                'title' => 'Coffee, Tea, Pastry',
                'description' => 'Coffee, tea, cocoa and substitutes therefor; rice, pasta and noodles; bread, pastries and confectionery. Includes traditional Saudi coffee (Qahwa), dates, and regional sweets like Kunafa and Qatayef.',
                'examples' => 'arabic coffee,qahwa,dates,kunafa,qatayef,ma\'amoul,saudi sweets,coffee,tea,bread,cake,chocolate,sugar,rice,kabsa rice',
                'icon' => 'fa-coffee',
                'color' => '#8d6e63',
                'is_active' => true,
                'notes' => 'Saudi version emphasizes traditional coffee and dates culture',
            ]);

            NiceClassification::create([
                'country_id' => $saudiArabia->id,
                'class_number' => 30,
                'language' => 'ar',
                'title' => 'قهوة، شاي، معجنات',
                'description' => 'قهوة، شاي، كاكاو وبدائلها؛ أرز، معكرونة وشعيرية؛ خبز، معجنات وحلويات. يشمل القهوة العربية، التمر، والحلويات التقليدية مثل الكنافة والقطايف.',
                'examples' => 'قهوة عربية,قهوة,تمر,كنافة,قطايف,معمول,حلويات سعودية,شاي,خبز,كيك,شوكولاتة,سكر,رز,أرز الكبسة',
                'icon' => 'fa-coffee',
                'color' => '#8d6e63',
                'is_active' => true,
                'notes' => 'النسخة السعودية تركز على ثقافة القهوة والتمر التقليدية',
            ]);

            $this->command->info('✓ Saudi Arabia-specific Nice Classifications seeded (Classes 25, 30)');
        }

        // Example: International default (NULL country_id) for Class 9 (Electronics)
        // This can be used as fallback if no country-specific version exists
        NiceClassification::create([
            'country_id' => null,
            'class_number' => 9,
            'language' => 'en',
            'title' => 'Electronics & Software (International)',
            'description' => 'Scientific, research, navigation, surveying, photographic, cinematographic, audiovisual, optical, weighing, measuring, signalling, detecting, testing, inspecting, life-saving and teaching apparatus and instruments; apparatus and instruments for recording, transmitting, reproducing or processing sound, images or data; recorded and downloadable media, computer software.',
            'examples' => 'computer,phone,software,electronic,camera,mobile,smartphone,tablet,laptop,smart watch,application,app',
            'icon' => 'fa-laptop',
            'color' => '#3498db',
            'is_active' => true,
            'notes' => 'International standard version',
        ]);

        $this->command->info('✓ International Nice Classification seeded (Class 9)');
        
        $this->command->info('');
        $this->command->info('========================================');
        $this->command->info('Nice Classification Seeder Complete!');
        $this->command->info('========================================');
        $this->command->info('');
        $this->command->info('What was seeded:');
        $this->command->info('- Saudi Arabia specific versions (Classes 25, 30) in EN & AR');
        $this->command->info('- International default version (Class 9)');
        $this->command->info('');
        $this->command->info('Note: The system will fall back to hardcoded data for classes');
        $this->command->info('      that are not in the database.');
        $this->command->info('');
    }
}
