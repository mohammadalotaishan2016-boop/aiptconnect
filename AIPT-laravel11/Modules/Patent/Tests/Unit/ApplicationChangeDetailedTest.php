<?php

namespace Modules\Patent\Tests\Unit;

use Modules\Patent\Tests\TestCase;
use Modules\Patent\Entities\ApplicationChange;
use Modules\Patent\Entities\PatentTicket;
use Modules\Patent\Database\Factories\PatentTicketFactory;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ApplicationChangeDetailedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Force testing database configuration
        config(['database.default' => 'testing']);
        config(['database.connections.testing.database' => 'aipt_testing']);
    }

    /** @test */
    public function it_can_create_application_change_with_all_required_fields()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $changeData = [
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'old_value' => 'Pending',
            'new_value' => 'Active',
            'description' => 'Application status updated from Pending to Active',
            'added_by' => 1,
        ];

        $change = ApplicationChange::create($changeData);

        $this->assertInstanceOf(ApplicationChange::class, $change);
        $this->assertEquals($patent->id, $change->patent_id);
        $this->assertEquals('status_update', $change->change_type);
        $this->assertEquals('Pending', $change->old_value);
        $this->assertEquals('Active', $change->new_value);
        $this->assertDatabaseHas('pt_application_changes', ['patent_id' => $patent->id]);
    }

    /** @test */
    public function it_validates_required_fields()
    {
        $this->expectException(\Illuminate\Database\QueryException::class);

        ApplicationChange::create([
            'change_type' => 'status_update',
            // Missing required fields
        ]);
    }

    /** @test */
    public function it_handles_different_change_types()
    {
        $patent = PatentTicketFactory::new()->create();
        $changeTypes = [
            'status_update',
            'title_change',
            'client_ref_update',
            'annual_fee_update',
            'associate_change',
            'procedure_change',
            'method_change',
            'attachment_update',
            'pct_info_update',
            'deadline_change'
        ];
        
        foreach ($changeTypes as $changeType) {
            $change = ApplicationChange::create([
                'patent_id' => $patent->id,
                'change_type' => $changeType,
                'old_value' => 'Old Value',
                'new_value' => 'New Value',
                'description' => "Change type: {$changeType}",
                'added_by' => 1,
            ]);
            $this->assertEquals($changeType, $change->change_type);
        }
    }

    /** @test */
    public function it_handles_null_optional_fields()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $change = ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'old_value' => 'Pending',
            'new_value' => 'Active',
            'description' => null,
            'added_by' => 1,
        ]);

        $this->assertNull($change->description);
    }

    /** @test */
    public function it_has_patent_relationship()
    {
        $patent = PatentTicketFactory::new()->create(['aipt_ref' => 'AIPT-001']);
        
        $change = ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'old_value' => 'Pending',
            'new_value' => 'Active',
            'description' => 'Status updated',
            'added_by' => 1,
        ]);

        $this->assertInstanceOf(PatentTicket::class, $change->patent);
        $this->assertEquals('AIPT-001', $change->patent->aipt_ref);
    }

    /** @test */
    public function it_can_scope_by_change_type()
    {
        $patent = PatentTicketFactory::new()->create();
        
        ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'old_value' => 'Pending',
            'new_value' => 'Active',
            'added_by' => 1,
        ]);
        
        ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'title_change',
            'old_value' => 'Old Title',
            'new_value' => 'New Title',
            'added_by' => 1,
        ]);

        $statusChanges = ApplicationChange::where('change_type', 'status_update')->get();
        $this->assertCount(1, $statusChanges);
    }

    /** @test */
    public function it_can_scope_by_patent()
    {
        $patent1 = PatentTicketFactory::new()->create();
        $patent2 = PatentTicketFactory::new()->create();
        
        ApplicationChange::create([
            'patent_id' => $patent1->id,
            'change_type' => 'status_update',
            'old_value' => 'Pending',
            'new_value' => 'Active',
            'added_by' => 1,
        ]);
        
        ApplicationChange::create([
            'patent_id' => $patent1->id,
            'change_type' => 'title_change',
            'old_value' => 'Old Title',
            'new_value' => 'New Title',
            'added_by' => 1,
        ]);
        
        ApplicationChange::create([
            'patent_id' => $patent2->id,
            'change_type' => 'status_update',
            'old_value' => 'Pending',
            'new_value' => 'Active',
            'added_by' => 1,
        ]);

        $patent1Changes = ApplicationChange::where('patent_id', $patent1->id)->get();
        $this->assertCount(2, $patent1Changes);
    }

    /** @test */
    public function it_can_scope_by_date_range()
    {
        $patent = PatentTicketFactory::new()->create();
        
        ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'old_value' => 'Pending',
            'new_value' => 'Active',
            'created_at' => Carbon::now()->subDays(30),
            'added_by' => 1,
        ]);
        
        ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'title_change',
            'old_value' => 'Old Title',
            'new_value' => 'New Title',
            'created_at' => Carbon::now()->subDays(5),
            'added_by' => 1,
        ]);

        $recentChanges = ApplicationChange::whereBetween('created_at', [
            Carbon::now()->subDays(10),
            Carbon::now()
        ])->get();

        $this->assertCount(1, $recentChanges);
    }

    /** @test */
    public function it_can_track_status_changes()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $statusChanges = [
            ['old' => 'Draft', 'new' => 'Pending'],
            ['old' => 'Pending', 'new' => 'Active'],
            ['old' => 'Active', 'new' => 'Approved'],
        ];

        foreach ($statusChanges as $statusChange) {
            ApplicationChange::create([
                'patent_id' => $patent->id,
                'change_type' => 'status_update',
                'old_value' => $statusChange['old'],
                'new_value' => $statusChange['new'],
                'description' => "Status changed from {$statusChange['old']} to {$statusChange['new']}",
                'added_by' => 1,
            ]);
        }

        $patentStatusChanges = ApplicationChange::where('patent_id', $patent->id)
            ->where('change_type', 'status_update')
            ->orderBy('created_at')
            ->get();

        $this->assertCount(3, $patentStatusChanges);
        $this->assertEquals('Draft', $patentStatusChanges->first()->old_value);
        $this->assertEquals('Approved', $patentStatusChanges->last()->new_value);
    }

    /** @test */
    public function it_can_track_title_changes()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $titleChanges = [
            'Original Patent Title',
            'Updated Patent Title',
            'Final Patent Title',
        ];

        for ($i = 0; $i < count($titleChanges) - 1; $i++) {
            ApplicationChange::create([
                'patent_id' => $patent->id,
                'change_type' => 'title_change',
                'old_value' => $titleChanges[$i],
                'new_value' => $titleChanges[$i + 1],
                'description' => "Title updated from '{$titleChanges[$i]}' to '{$titleChanges[$i + 1]}'",
                'added_by' => 1,
            ]);
        }

        $titleChanges = ApplicationChange::where('patent_id', $patent->id)
            ->where('change_type', 'title_change')
            ->get();

        $this->assertCount(2, $titleChanges);
    }

    /** @test */
    public function it_can_track_annual_fee_changes()
    {
        $patent = PatentTicketFactory::new()->create();
        
        ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'annual_fee_update',
            'old_value' => '1000.00',
            'new_value' => '1500.00',
            'description' => 'Annual fee increased from $1000 to $1500',
            'added_by' => 1,
        ]);

        $feeChange = ApplicationChange::where('patent_id', $patent->id)
            ->where('change_type', 'annual_fee_update')
            ->first();

        $this->assertEquals('1000.00', $feeChange->old_value);
        $this->assertEquals('1500.00', $feeChange->new_value);
    }

    /** @test */
    public function it_can_track_associate_changes()
    {
        $patent = PatentTicketFactory::new()->create();
        
        ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'associate_change',
            'old_value' => 'Associate A',
            'new_value' => 'Associate B',
            'description' => 'Associate changed from Associate A to Associate B',
            'added_by' => 1,
        ]);

        $associateChange = ApplicationChange::where('patent_id', $patent->id)
            ->where('change_type', 'associate_change')
            ->first();

        $this->assertEquals('Associate A', $associateChange->old_value);
        $this->assertEquals('Associate B', $associateChange->new_value);
    }

    /** @test */
    public function it_can_track_procedure_changes()
    {
        $patent = PatentTicketFactory::new()->create();
        
        ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'procedure_change',
            'old_value' => 'Direct Filing',
            'new_value' => 'PCT Filing',
            'description' => 'Procedure changed from Direct Filing to PCT Filing',
            'added_by' => 1,
        ]);

        $procedureChange = ApplicationChange::where('patent_id', $patent->id)
            ->where('change_type', 'procedure_change')
            ->first();

        $this->assertEquals('Direct Filing', $procedureChange->old_value);
        $this->assertEquals('PCT Filing', $procedureChange->new_value);
    }

    /** @test */
    public function it_can_track_attachment_changes()
    {
        $patent = PatentTicketFactory::new()->create();
        
        ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'attachment_update',
            'old_value' => 'old-document.pdf',
            'new_value' => 'new-document.pdf',
            'description' => 'Attachment updated from old-document.pdf to new-document.pdf',
            'added_by' => 1,
        ]);

        $attachmentChange = ApplicationChange::where('patent_id', $patent->id)
            ->where('change_type', 'attachment_update')
            ->first();

        $this->assertEquals('old-document.pdf', $attachmentChange->old_value);
        $this->assertEquals('new-document.pdf', $attachmentChange->new_value);
    }

    /** @test */
    public function it_can_track_pct_info_changes()
    {
        $patent = PatentTicketFactory::new()->create();
        
        ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'pct_info_update',
            'old_value' => 'PCT/US2023/001234',
            'new_value' => 'PCT/US2024/001234',
            'description' => 'PCT number updated from PCT/US2023/001234 to PCT/US2024/001234',
            'added_by' => 1,
        ]);

        $pctChange = ApplicationChange::where('patent_id', $patent->id)
            ->where('change_type', 'pct_info_update')
            ->first();

        $this->assertEquals('PCT/US2023/001234', $pctChange->old_value);
        $this->assertEquals('PCT/US2024/001234', $pctChange->new_value);
    }

    /** @test */
    public function it_can_track_deadline_changes()
    {
        $patent = PatentTicketFactory::new()->create();
        
        ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'deadline_change',
            'old_value' => '2024-06-15',
            'new_value' => '2024-07-15',
            'description' => 'Deadline extended from 2024-06-15 to 2024-07-15',
            'added_by' => 1,
        ]);

        $deadlineChange = ApplicationChange::where('patent_id', $patent->id)
            ->where('change_type', 'deadline_change')
            ->first();

        $this->assertEquals('2024-06-15', $deadlineChange->old_value);
        $this->assertEquals('2024-07-15', $deadlineChange->new_value);
    }

    /** @test */
    public function it_can_get_changes_by_user()
    {
        $patent = PatentTicketFactory::new()->create();
        
        ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'old_value' => 'Pending',
            'new_value' => 'Active',
            'added_by' => 1,
        ]);
        
        ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'title_change',
            'old_value' => 'Old Title',
            'new_value' => 'New Title',
            'added_by' => 2,
        ]);

        $user1Changes = ApplicationChange::where('added_by', 1)->get();
        $this->assertCount(1, $user1Changes);
    }

    /** @test */
    public function it_can_get_recent_changes()
    {
        $patent = PatentTicketFactory::new()->create();
        
        ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'old_value' => 'Pending',
            'new_value' => 'Active',
            'created_at' => Carbon::now()->subDays(30),
            'added_by' => 1,
        ]);
        
        ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'title_change',
            'old_value' => 'Old Title',
            'new_value' => 'New Title',
            'created_at' => Carbon::now()->subDays(5),
            'added_by' => 1,
        ]);

        $recentChanges = ApplicationChange::where('created_at', '>=', Carbon::now()->subDays(10))
            ->orderBy('created_at', 'desc')
            ->get();

        $this->assertCount(1, $recentChanges);
        $this->assertEquals('title_change', $recentChanges->first()->change_type);
    }

    /** @test */
    public function it_can_handle_bulk_changes()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $changesData = [];
        for ($i = 1; $i <= 5; $i++) {
            $changesData[] = [
                'patent_id' => $patent->id,
                'change_type' => 'status_update',
                'old_value' => "Status {$i}",
                'new_value' => "Status " . ($i + 1),
                'description' => "Change {$i}",
                'added_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        ApplicationChange::insert($changesData);

        $patentChanges = ApplicationChange::where('patent_id', $patent->id)->get();
        $this->assertCount(5, $patentChanges);
    }

    /** @test */
    public function it_can_search_changes_by_description()
    {
        $patent = PatentTicketFactory::new()->create();
        
        ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'old_value' => 'Pending',
            'new_value' => 'Active',
            'description' => 'Status updated by admin user',
            'added_by' => 1,
        ]);
        
        ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'title_change',
            'old_value' => 'Old Title',
            'new_value' => 'New Title',
            'description' => 'Title updated by system',
            'added_by' => 1,
        ]);

        $adminChanges = ApplicationChange::where('description', 'LIKE', '%admin%')->get();
        $this->assertCount(1, $adminChanges);
    }

    /** @test */
    public function it_can_handle_change_statistics()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $changeTypes = ['status_update', 'title_change', 'annual_fee_update', 'associate_change'];
        
        foreach ($changeTypes as $changeType) {
            ApplicationChange::create([
                'patent_id' => $patent->id,
                'change_type' => $changeType,
                'old_value' => 'Old Value',
                'new_value' => 'New Value',
                'added_by' => 1,
            ]);
        }

        $totalChanges = ApplicationChange::count();
        $statusChanges = ApplicationChange::where('change_type', 'status_update')->count();
        $patentChanges = ApplicationChange::where('patent_id', $patent->id)->count();

        $this->assertEquals(4, $totalChanges);
        $this->assertEquals(1, $statusChanges);
        $this->assertEquals(4, $patentChanges);
    }

    /** @test */
    public function it_can_handle_change_audit_trail()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $changes = [
            ['type' => 'status_update', 'old' => 'Draft', 'new' => 'Pending'],
            ['type' => 'title_change', 'old' => 'Draft Title', 'new' => 'Final Title'],
            ['type' => 'status_update', 'old' => 'Pending', 'new' => 'Active'],
        ];

        foreach ($changes as $change) {
            ApplicationChange::create([
                'patent_id' => $patent->id,
                'change_type' => $change['type'],
                'old_value' => $change['old'],
                'new_value' => $change['new'],
                'description' => "Changed from {$change['old']} to {$change['new']}",
                'added_by' => 1,
            ]);
        }

        $auditTrail = ApplicationChange::where('patent_id', $patent->id)
            ->orderBy('created_at')
            ->get();

        $this->assertCount(3, $auditTrail);
        $this->assertEquals('Draft', $auditTrail->first()->old_value);
        $this->assertEquals('Active', $auditTrail->last()->new_value);
    }
}
