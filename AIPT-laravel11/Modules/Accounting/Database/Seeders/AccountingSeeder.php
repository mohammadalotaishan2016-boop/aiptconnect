<?php

namespace Modules\Accounting\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Accounting\Entities\Client;
use Modules\Accounting\Entities\Section;
use Modules\Accounting\Entities\Service;
use Modules\Accounting\Entities\Invoice;
use Modules\Accounting\Entities\InvoiceItem;
use Modules\Accounting\Entities\InvoicePayment;
use Modules\Accounting\Entities\Statement;
use Modules\Accounting\Entities\StatementLine;
use Modules\Accounting\Entities\ClientCredit;
use Modules\Accounting\Entities\Attachment;
use App\Models\User;
use App\Models\Country;

class AccountingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $this->command->info('Starting Accounting Module Seeding...');

        // Ensure we have users and countries
        if (User::count() === 0) {
            $this->command->error('No users found. Please run user seeders first.');
            return;
        }

        if (Country::count() === 0) {
            $this->command->error('No countries found. Please run country seeders first.');
            return;
        }

        // Seed Sections
        $this->seedSections();

        // Seed Services
        $this->seedServices();

        // Seed Clients
        $this->seedClients();

        // Seed Invoices and related data
        $this->seedInvoices();

        // Seed Statements and related data
        $this->seedStatements();

        // Seed Client Credits
        $this->seedClientCredits();

        // Seed Attachments
        $this->seedAttachments();

        $this->command->info('Accounting Module seeding completed successfully!');
    }

    /**
     * Seed sections with predefined data
     */
    private function seedSections()
    {
        $this->command->info('Seeding Sections...');

        $sections = [
            'Trademark Services' => 'Comprehensive trademark registration, renewal, and protection services',
            'Patent Services' => 'Patent filing, search, and prosecution services',
            'Copyright Services' => 'Copyright registration and protection services',
            'Legal Consultation' => 'Expert legal advice and consultation services',
            'Documentation' => 'Legal document preparation and review services',
            'Translation Services' => 'Professional document translation services',
            'Notarization' => 'Document notarization and certification services',
            'Legal Research' => 'Comprehensive legal research and analysis',
            'Contract Review' => 'Contract drafting, review, and negotiation services',
            'Intellectual Property' => 'IP portfolio management and protection',
            'Corporate Services' => 'Company registration and corporate legal services',
            'Litigation Support' => 'Legal support for litigation proceedings',
            'Due Diligence' => 'Legal due diligence and compliance services',
            'Compliance Services' => 'Regulatory compliance and audit services',
            'International Law' => 'International legal services and cross-border matters',
            'Commercial Law' => 'Commercial legal services and business law',
            'Employment Law' => 'Employment and labor law services',
            'Real Estate Law' => 'Real estate legal services and property law',
            'Tax Law' => 'Tax law services and tax planning',
            'Family Law' => 'Family law and personal legal services'
        ];

        foreach ($sections as $name => $description) {
            Section::firstOrCreate(
                ['section_name' => $name],
                [
                    'description' => $description,
                    'added_by' => User::inRandomOrder()->first()->id
                ]
            );
        }

        $this->command->info('Sections seeded: ' . Section::count());
    }

    /**
     * Seed services with predefined data
     */
    private function seedServices()
    {
        $this->command->info('Seeding Services...');

        $services = [
            'Trademark Registration' => 'Trademark Services',
            'Trademark Renewal' => 'Trademark Services',
            'Trademark Opposition' => 'Trademark Services',
            'Trademark Cancellation' => 'Trademark Services',
            'Patent Filing' => 'Patent Services',
            'Patent Search' => 'Patent Services',
            'Patent Prosecution' => 'Patent Services',
            'Copyright Registration' => 'Copyright Services',
            'Legal Opinion' => 'Legal Consultation',
            'Contract Drafting' => 'Documentation',
            'Document Translation' => 'Translation Services',
            'Document Notarization' => 'Notarization',
            'Legal Research Report' => 'Legal Research',
            'Contract Review' => 'Contract Review',
            'IP Portfolio Management' => 'Intellectual Property',
            'Company Registration' => 'Corporate Services',
            'Legal Due Diligence' => 'Due Diligence',
            'Compliance Audit' => 'Compliance Services',
            'International Contract Review' => 'International Law',
            'Commercial Agreement' => 'Commercial Law'
        ];

        foreach ($services as $serviceName => $sectionName) {
            $section = Section::where('section_name', $sectionName)->first();
            
            Service::firstOrCreate(
                ['service_name' => $serviceName],
                [
                    'section_name' => $sectionName,
                    'description' => 'Professional ' . strtolower($serviceName) . ' services',
                    'acc_sections_id' => $section?->id
                ]
            );
        }

        $this->command->info('Services seeded: ' . Service::count());
    }

    /**
     * Seed clients with realistic data
     */
    private function seedClients()
    {
        $this->command->info('Seeding Clients...');

        // Create 50 clients with realistic data
        Client::factory(50)->create();

        $this->command->info('Clients seeded: ' . Client::count());
    }

    /**
     * Seed invoices and related data
     */
    private function seedInvoices()
    {
        $this->command->info('Seeding Invoices and related data...');

        $clients = Client::all();
        $faker = \Faker\Factory::create();
        
        foreach ($clients as $client) {
            // Create 1-5 invoices per client
            $invoiceCount = rand(1, 5);
            
            for ($i = 0; $i < $invoiceCount; $i++) {
                $invoice = Invoice::factory()->create([
                    'client_id' => $client->id,
                    'status' => $faker->randomElement(['draft', 'issued', 'paid', 'paid_partial', 'non_paid'])
                ]);

                // Create 1-8 invoice items per invoice
                $itemCount = rand(1, 8);
                InvoiceItem::factory($itemCount)->create([
                    'invoice_id' => $invoice->id
                ]);

                // Create payments for paid invoices
                if (in_array($invoice->status, ['paid', 'paid_partial'])) {
                    $paymentCount = rand(1, 3);
                    InvoicePayment::factory($paymentCount)->create([
                        'invoice_id' => $invoice->id
                    ]);
                }
            }
        }

        $this->command->info('Invoices seeded: ' . Invoice::count());
        $this->command->info('Invoice Items seeded: ' . InvoiceItem::count());
        $this->command->info('Invoice Payments seeded: ' . InvoicePayment::count());
    }

    /**
     * Seed statements and related data
     */
    private function seedStatements()
    {
        $this->command->info('Seeding Statements and related data...');

        $clients = Client::all();
        $faker = \Faker\Factory::create();
        
        foreach ($clients as $client) {
            // Create 1-3 statements per client
            $statementCount = rand(1, 3);
            
            for ($i = 0; $i < $statementCount; $i++) {
                $periodStart = $faker->dateTimeBetween('-1 year', '-1 month');
                $periodEnd = $faker->optional(0.7)->dateTimeBetween($periodStart, 'now');
                
                $statement = Statement::factory()->create([
                    'client_id' => $client->id,
                    'period_start' => $periodStart,
                    'period_end' => $periodEnd
                ]);

                // Create 5-15 statement lines per statement
                $lineCount = rand(5, 15);
                StatementLine::factory($lineCount)->create([
                    'statement_id' => $statement->id
                ]);
            }
        }

        $this->command->info('Statements seeded: ' . Statement::count());
        $this->command->info('Statement Lines seeded: ' . StatementLine::count());
    }

    /**
     * Seed client credits
     */
    private function seedClientCredits()
    {
        $this->command->info('Seeding Client Credits...');

        $clients = Client::all();
        
        foreach ($clients as $client) {
            // Create 0-3 credits per client
            $creditCount = rand(0, 3);
            
            if ($creditCount > 0) {
                ClientCredit::factory($creditCount)->create([
                    'client_id' => $client->id
                ]);
            }
        }

        $this->command->info('Client Credits seeded: ' . ClientCredit::count());
    }

    /**
     * Seed attachments
     */
    private function seedAttachments()
    {
        $this->command->info('Seeding Attachments...');

        // Create attachments for clients
        $clients = Client::all();
        foreach ($clients as $client) {
            $attachmentCount = rand(0, 3);
            if ($attachmentCount > 0) {
                Attachment::factory($attachmentCount)->create([
                    'attachable_type' => Client::class,
                    'attachable_id' => $client->id
                ]);
            }
        }

        // Create attachments for invoices
        $invoices = Invoice::all();
        foreach ($invoices as $invoice) {
            $attachmentCount = rand(0, 2);
            if ($attachmentCount > 0) {
                Attachment::factory($attachmentCount)->create([
                    'attachable_type' => Invoice::class,
                    'attachable_id' => $invoice->id
                ]);
            }
        }

        // Create attachments for statements
        $statements = Statement::all();
        foreach ($statements as $statement) {
            $attachmentCount = rand(0, 1);
            if ($attachmentCount > 0) {
                Attachment::factory($attachmentCount)->create([
                    'attachable_type' => Statement::class,
                    'attachable_id' => $statement->id
                ]);
            }
        }

        $this->command->info('Attachments seeded: ' . Attachment::count());
    }
} 