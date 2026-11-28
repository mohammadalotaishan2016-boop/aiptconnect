<?php

namespace Modules\Patent\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Faker\Factory as Faker;

class ApplicationChangeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = Faker::create();
        
        // Get existing patent applications
        $applications = DB::table('pt_patent_tkts')->pluck('id')->toArray();
        
        if (empty($applications)) {
            $this->command->warn('No patent applications found. Creating some test applications first...');
            $this->createTestApplications();
            $applications = DB::table('pt_patent_tkts')->pluck('id')->toArray();
        }
        
        // Get existing users
        $users = DB::table('users')->pluck('id')->toArray();
        
        if (empty($users)) {
            $this->command->warn('No users found. Please ensure you have users in your database.');
            return;
        }
        
        $this->command->info('Creating application changes for testing...');
        
        // Clear existing test data
        DB::table('pt_application_changes')->where('description', 'LIKE', '%[TEST]%')->delete();
        
        $changes = [];
        $changeTypes = [
            'create' => ['severity' => 'high', 'section' => 'main_application'],
            'update' => ['severity' => 'medium', 'section' => 'main_application'],
            'status_change' => ['severity' => 'high', 'section' => 'main_application'],
            'client_added' => ['severity' => 'medium', 'section' => 'relationships'],
            'client_removed' => ['severity' => 'medium', 'section' => 'relationships'],
            'applicant_added' => ['severity' => 'medium', 'section' => 'relationships'],
            'applicant_removed' => ['severity' => 'medium', 'section' => 'relationships'],
            'country_added' => ['severity' => 'medium', 'section' => 'relationships'],
            'country_removed' => ['severity' => 'medium', 'section' => 'relationships'],
            'country_details_updated' => ['severity' => 'medium', 'section' => 'country_details'],
            'assignment_added' => ['severity' => 'low', 'section' => 'relationships'],
            'assignment_removed' => ['severity' => 'low', 'section' => 'relationships'],
            'attachment_uploaded' => ['severity' => 'low', 'section' => 'attachments'],
            'comment_added' => ['severity' => 'low', 'section' => 'comments'],
            'deadline_updated' => ['severity' => 'high', 'section' => 'deadlines'],
        ];
        
        $fields = [
            'application_status' => ['Active', 'Under filing', 'Closed', 'Rejected', 'Inactive'],
            'client_ref' => ['CLI-2024-001', 'CLI-2024-002', 'CLI-2024-003'],
            'aipt_ref' => ['AIPT-2024-001', 'AIPT-2024-002', 'AIPT-2024-003'],
            'application_title' => ['Smart Device Patent', 'AI Algorithm Patent', 'Medical Device Patent'],
            'pct_no' => ['PCT/US2024/001', 'PCT/US2024/002', 'PCT/US2024/003'],
            'pct_date' => ['2024-01-15', '2024-02-20', '2024-03-10'],
        ];
        
        // Generate changes for the last 90 days
        $startDate = Carbon::now()->subDays(90);
        $endDate = Carbon::now();
        
        foreach ($applications as $applicationId) {
            $numChanges = $faker->numberBetween(5, 25); // Random number of changes per application
            
            for ($i = 0; $i < $numChanges; $i++) {
                $changeType = $faker->randomElement(array_keys($changeTypes));
                $config = $changeTypes[$changeType];
                
                $changedAt = $faker->dateTimeBetween($startDate, $endDate);
                $userId = $faker->randomElement($users);
                
                $change = [
                    'application_id' => $applicationId,
                    'application_type' => 'pt_patent_tkts',
                    'change_type' => $changeType,
                    'field_name' => null,
                    'old_value' => null,
                    'new_value' => null,
                    'metadata' => null,
                    'section' => $config['section'],
                    'severity' => $config['severity'],
                    'description' => null,
                    'is_system_change' => $faker->boolean(20), // 20% chance of system changes
                    'ip_address' => $faker->ipv4,
                    'user_agent' => $faker->userAgent,
                    'changed_by' => $faker->boolean(80) ? $userId : null, // 80% have user attribution
                    'changed_at' => $changedAt,
                    'created_at' => $changedAt,
                    'updated_at' => $changedAt,
                ];
                
                // Add specific data based on change type
                switch ($changeType) {
                    case 'create':
                        $change['description'] = '[TEST] Application created with initial data';
                        $change['metadata'] = json_encode([
                            'application_title' => $faker->randomElement($fields['application_title']),
                            'aipt_ref' => $faker->randomElement($fields['aipt_ref']),
                            'client_ref' => $faker->randomElement($fields['client_ref']),
                        ]);
                        break;
                        
                    case 'update':
                        $field = $faker->randomElement(array_keys($fields));
                        $oldValue = $faker->randomElement($fields[$field]);
                        $newValue = $faker->randomElement($fields[$field]);
                        
                        $change['field_name'] = $field;
                        $change['old_value'] = $oldValue;
                        $change['new_value'] = $newValue;
                        $change['description'] = "[TEST] Field '{$field}' updated from '{$oldValue}' to '{$newValue}'";
                        $change['metadata'] = json_encode([
                            'field_label' => ucfirst(str_replace('_', ' ', $field)),
                            'field_type' => 'text',
                        ]);
                        break;
                        
                    case 'status_change':
                        $oldStatus = $faker->randomElement($fields['application_status']);
                        $newStatus = $faker->randomElement($fields['application_status']);
                        
                        $change['field_name'] = 'application_status';
                        $change['old_value'] = $oldStatus;
                        $change['new_value'] = $newStatus;
                        $change['description'] = "[TEST] Application status changed from '{$oldStatus}' to '{$newStatus}'";
                        $change['metadata'] = json_encode([
                            'status_transition' => "{$oldStatus} → {$newStatus}",
                            'requires_notification' => $faker->boolean(30),
                        ]);
                        break;
                        
                    case 'client_added':
                    case 'client_removed':
                        $clientName = $faker->company;
                        $action = str_replace('client_', '', $changeType);
                        $change['description'] = "[TEST] Client '{$clientName}' {$action}";
                        $change['metadata'] = json_encode([
                            'client_id' => $faker->numberBetween(1, 100),
                            'client_name' => $clientName,
                            'relationship_type' => 'client',
                            'action' => $action,
                        ]);
                        break;
                        
                    case 'applicant_added':
                    case 'applicant_removed':
                        $applicantName = $faker->name;
                        $action = str_replace('applicant_', '', $changeType);
                        $change['description'] = "[TEST] Applicant '{$applicantName}' {$action}";
                        $change['metadata'] = json_encode([
                            'applicant_id' => $faker->numberBetween(1, 100),
                            'applicant_name' => $applicantName,
                            'relationship_type' => 'applicant',
                            'action' => $action,
                        ]);
                        break;
                        
                    case 'country_added':
                    case 'country_removed':
                        $countryName = $faker->country;
                        $action = str_replace('country_', '', $changeType);
                        $change['description'] = "[TEST] Country '{$countryName}' {$action}";
                        $change['metadata'] = json_encode([
                            'country_id' => $faker->numberBetween(1, 50),
                            'country_name' => $countryName,
                            'relationship_type' => 'country',
                            'action' => $action,
                        ]);
                        break;
                        
                    case 'country_details_updated':
                        $field = $faker->randomElement(['filing_no', 'filing_date', 'priority_no', 'priority_date', 'route']);
                        $change['field_name'] = $field;
                        $change['old_value'] = $faker->randomElement(['12345', '2024-01-01', 'PR-001', 'Regular']);
                        $change['new_value'] = $faker->randomElement(['67890', '2024-02-01', 'PR-002', 'PCT']);
                        $change['description'] = "[TEST] Country details updated: " . ucfirst(str_replace('_', ' ', $field));
                        $change['metadata'] = json_encode([
                            'country_id' => $faker->numberBetween(1, 50),
                            'field_label' => ucfirst(str_replace('_', ' ', $field)),
                        ]);
                        break;
                        
                    case 'assignment_added':
                    case 'assignment_removed':
                        $userName = $faker->name;
                        $action = str_replace('assignment_', '', $changeType);
                        $change['description'] = "[TEST] User assignment {$action}: {$userName}";
                        $change['metadata'] = json_encode([
                            'user_id' => $faker->randomElement($users),
                            'username' => $userName,
                            'relationship_type' => 'assigned_user',
                            'action' => $action,
                        ]);
                        break;
                        
                    case 'attachment_uploaded':
                        $fileName = $faker->randomElement(['patent_draft.pdf', 'claims.docx', 'drawings.png', 'specification.pdf']);
                        $change['description'] = "[TEST] File uploaded: {$fileName}";
                        $change['metadata'] = json_encode([
                            'file_name' => $fileName,
                            'file_path' => "uploads/patents/{$fileName}",
                            'file_type' => 'attachment',
                            'file_size' => $faker->numberBetween(1024, 5242880), // 1KB to 5MB
                        ]);
                        break;
                        
                    case 'comment_added':
                        $comment = $faker->sentence(10);
                        $change['description'] = "[TEST] Comment added to application";
                        $change['metadata'] = json_encode([
                            'comment' => $comment,
                            'comment_length' => strlen($comment),
                        ]);
                        break;
                        
                    case 'deadline_updated':
                        $change['field_name'] = 'deadline_date';
                        $change['old_value'] = $faker->date();
                        $change['new_value'] = $faker->date();
                        $change['description'] = "[TEST] Deadline updated";
                        $change['metadata'] = json_encode([
                            'deadline_type' => $faker->randomElement(['filing', 'response', 'examination']),
                            'country_id' => $faker->numberBetween(1, 50),
                        ]);
                        break;
                }
                
                $changes[] = $change;
            }
        }
        
        // Insert changes in batches
        $chunks = array_chunk($changes, 100);
        foreach ($chunks as $chunk) {
            DB::table('pt_application_changes')->insert($chunk);
        }
        
        $this->command->info('Successfully created ' . count($changes) . ' test changes for ' . count($applications) . ' applications.');
        
        // Show some statistics
        $this->showStatistics();
    }
    
    /**
     * Create some test applications if none exist
     */
    private function createTestApplications(): void
    {
        $faker = Faker::create();
        
        // Get a user ID for the added_by field
        $userId = DB::table('users')->first()->id ?? 1;
        
        $applications = [];
        for ($i = 1; $i <= 5; $i++) {
            $applications[] = [
                'application_status' => $faker->randomElement(['Active', 'Under filing', 'Closed']),
                'client_ref' => "TEST-CLI-{$i}",
                'aipt_ref' => "TEST-AIPT-{$i}",
                'application_title' => $faker->sentence(4),
                'pct_no' => "TEST-PCT-{$i}",
                'pct_date' => $faker->date(),
                'added_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        
        DB::table('pt_patent_tkts')->insert($applications);
        $this->command->info('Created 5 test patent applications.');
    }
    
    /**
     * Show statistics about the generated data
     */
    private function showStatistics(): void
    {
        $stats = DB::table('pt_application_changes')
            ->where('description', 'LIKE', '%[TEST]%')
            ->selectRaw('
                COUNT(*) as total_changes,
                COUNT(DISTINCT application_id) as applications_affected,
                change_type,
                severity,
                section,
                COUNT(*) as count
            ')
            ->groupBy('change_type', 'severity', 'section')
            ->get();
            
        $this->command->info("\n=== Test Data Statistics ===");
        $this->command->info("Total test changes: " . $stats->sum('count'));
        $this->command->info("Applications with changes: " . $stats->max('applications_affected'));
        
        $this->command->info("\nChange Types Distribution:");
        $typeStats = $stats->groupBy('change_type');
        foreach ($typeStats as $type => $records) {
            $count = $records->sum('count');
            $this->command->info("  {$type}: {$count}");
        }
        
        $this->command->info("\nSeverity Distribution:");
        $severityStats = $stats->groupBy('severity');
        foreach ($severityStats as $severity => $records) {
            $count = $records->sum('count');
            $this->command->info("  {$severity}: {$count}");
        }
        
        $this->command->info("\nSection Distribution:");
        $sectionStats = $stats->groupBy('section');
        foreach ($sectionStats as $section => $records) {
            $count = $records->sum('count');
            $this->command->info("  {$section}: {$count}");
        }
        
        $this->command->info("\n=== Ready for Testing ===");
        $this->command->info("You can now test the change detection system at:");
        
        $applicationIds = DB::table('pt_patent_tkts')->pluck('id')->toArray();
        foreach (array_slice($applicationIds, 0, 3) as $id) {
            $this->command->info("  http://127.0.0.1:8000/patents/changes/application/{$id}");
        }
        
        $this->command->info("Analytics dashboard:");
        $this->command->info("  http://127.0.0.1:8000/patents/changes/analytics");
    }
}
