<?php

namespace Database\Seeders;

use App\Models\NiceClassification;
use App\Services\NiceClassificationService;
use Illuminate\Database\Seeder;
use ReflectionMethod;

/**
 * Seeds international Nice Classification classes 1–45 into nice_classifications.
 */
class NiceClassificationFullSeeder extends Seeder
{
    public function run(): void
    {
        $method = new ReflectionMethod(NiceClassificationService::class, 'getHardcodedClasses');
        $method->setAccessible(true);
        /** @var array $classes */
        $classes = $method->invoke(null);

        $created = 0;
        $updated = 0;

        foreach ($classes as $classNumber => $data) {
            $row = NiceClassification::query()
                ->whereNull('country_id')
                ->where('class_number', (int) $classNumber)
                ->where('language', 'en')
                ->first();

            $payload = [
                'title' => $data['title'] ?? ('Class ' . $classNumber),
                'description' => $data['description'] ?? '',
                'examples' => isset($data['keywords']) ? implode(',', (array) $data['keywords']) : null,
                'icon' => $data['icon'] ?? 'fa-cube',
                'color' => $data['color'] ?? '#007bff',
                'is_active' => true,
                'notes' => 'International Nice Classification (seeded)',
            ];

            if ($row) {
                $row->update($payload);
                $updated++;
            } else {
                NiceClassification::create(array_merge($payload, [
                    'country_id' => null,
                    'class_number' => (int) $classNumber,
                    'language' => 'en',
                ]));
                $created++;
            }
        }

        $this->command?->info("Nice classifications seeded: {$created} created, {$updated} updated (EN international).");
        $this->command?->info('Total active international EN rows: ' . NiceClassification::query()
            ->whereNull('country_id')
            ->where('language', 'en')
            ->where('is_active', true)
            ->count());
    }
}
