<?php

namespace Modules\POA\Console\Commands;

use Illuminate\Console\Command;
use Modules\POA\Database\Seeders\POAAgentsSeeder;
use Modules\POA\Database\Seeders\POATemplatesSeeder;
use Modules\POA\Entities\POATemplate;
use Modules\POA\Entities\POAType;
use Modules\POA\Services\POACountryResolver;
use Modules\POA\Services\POALegalizedCountryProfile;

/**
 * Ensure all GCC + Egypt Legalized country templates exist (safe for production).
 *
 * php artisan poa:ensure-legalized-templates
 * php artisan poa:ensure-legalized-templates --agents
 * php artisan poa:ensure-legalized-templates --dry-run
 */
class EnsureLegalizedTemplatesCommand extends Command
{
    protected $signature = 'poa:ensure-legalized-templates
                            {--agents : Also re-seed POA agents (codes used by country profiles)}
                            {--dry-run : Show status without writing}';

    protected $description = 'Create missing Legalized POA country templates (SA, BH, KW, AE, QA, OM, EG)';

    public function handle(POALegalizedCountryProfile $profiles, POACountryResolver $resolver): int
    {
        $legalizedType = POAType::where('code', 'legalized')->first();
        if (! $legalizedType) {
            $this->error('Legalized POA type not found. Run: php artisan module:seed POA --class=POATypesSeeder');

            return self::FAILURE;
        }

        $rows = [];
        $missing = 0;
        $unmatched = 0;

        foreach ($profiles->definitions() as $iso => $definition) {
            $country = $resolver->find($definition['match'] ?? [], $iso);
            if (! $country) {
                $unmatched++;
                $rows[] = [$iso, implode('|', $definition['match'] ?? []), '—', '—', 'COUNTRY NOT FOUND'];
                continue;
            }

            $template = POATemplate::where('type_id', $legalizedType->id)
                ->where('country_id', $country['id'])
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->first();

            if ($template) {
                $rows[] = [$iso, $country['country_name'], $country['id'], $template->template_name, 'OK #'.$template->id];
            } else {
                $missing++;
                $rows[] = [
                    $iso,
                    $country['country_name'],
                    $country['id'],
                    $country['country_name'].' Legalized POA',
                    $this->option('dry-run') ? 'WOULD CREATE' : 'MISSING',
                ];
            }
        }

        $this->table(['ISO', 'Country', 'Country ID', 'Template', 'Status'], $rows);

        if ($this->option('dry-run')) {
            $this->warn($missing > 0
                ? "{$missing} template(s) missing. Re-run without --dry-run to create them."
                : 'All country templates present.');
            if ($unmatched > 0) {
                $this->warn("{$unmatched} profile(s) could not match a countries row — fix country code/name.");
            }

            return self::SUCCESS;
        }

        if ($this->option('agents')) {
            $this->info('Seeding POA agents…');
            $this->call('db:seed', ['--class' => POAAgentsSeeder::class, '--force' => true]);
        }

        if ($missing > 0 || $unmatched === 0) {
            $this->info('Running POATemplatesSeeder (create/update Legalized country templates)…');
            $this->call('db:seed', ['--class' => POATemplatesSeeder::class, '--force' => true]);
        }

        $this->newLine();
        $this->info('Active Legalized templates:');
        POATemplate::with('country')
            ->where('type_id', $legalizedType->id)
            ->where('is_active', true)
            ->orderBy('template_name')
            ->get()
            ->each(function (POATemplate $t) {
                $c = $t->country_id ? ($t->country->country_name ?? '#'.$t->country_id) : 'All countries';
                $this->line("  #{$t->id} {$t->template_name} → {$c}");
            });

        $this->newLine();
        $this->info('Refresh https://www.aipterp.com/poa/create — Legalized Country Template should list GCC + Egypt.');

        return self::SUCCESS;
    }
}
