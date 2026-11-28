<?php

namespace Modules\Patent\Tests\Integration;

use Modules\Patent\Tests\TestCase;
use Modules\Patent\Entities\PatentTicket;
use Modules\Patent\Entities\PatentTransaction;
use Modules\Patent\Entities\AnnualFeeDeadline;
use Modules\Patent\Entities\ApplicationChange;
use Modules\Patent\Database\Factories\PatentTicketFactory;
use Modules\Patent\Database\Factories\PatentTransactionFactory;
use Modules\Patent\Database\Factories\AnnualFeeDeadlineFactory;
use Modules\Patent\Services\AnnualFeeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PatentWorkflowIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected $annualFeeService;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Force testing database configuration
        config(['database.default' => 'testing']);
        config(['database.connections.testing.database' => 'aipt_testing']);
        
        $this->annualFeeService = new AnnualFeeService();
    }

    /** @test */
    public function it_can_handle_complete_patent_lifecycle()
    {
        // 1. Create a new patent application
        $patent = PatentTicketFactory::new()->create([
            'application_status' => 'Draft',
            'application_title' => 'Innovative Mobile Application',
            'client_ref' => 'CLIENT-001',
            'aipt_ref' => 'AIPT-001',
            'annual_fees' => 2000.00,
            'annual_fee_year' => 2025,
            'annual_fee_status' => 'pending',
        ]);

        $this->assertDatabaseHas('pt_patent_tkts', ['aipt_ref' => 'AIPT-001']);

        // 2. Update patent status to Pending
        $patent->update(['application_status' => 'Pending']);
        
        $this->assertDatabaseHas('pt_patent_tkts', [
            'id' => $patent->id,
            'application_status' => 'Pending'
        ]);

        // 3. Create initial transaction for filing fees
        $filingTransaction = PatentTransactionFactory::new()->create([
            'patent_id' => $patent->id,
            'transaction_type_id' => 1, // Filing fee
            'amount' => 500.00,
            'currency' => 'USD',
            'amount_usd' => 500.00,
            'status' => 'pending',
            'bill_status' => 'not_billed',
        ]);

        $this->assertDatabaseHas('pt_transactions', [
            'patent_id' => $patent->id,
            'amount' => 500.00
        ]);

        // 4. Create annual fee deadline
        $annualFeeDeadline = AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 2000.00,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('pt_annual_fee_deadlines', [
            'patent_id' => $patent->id,
            'amount' => 2000.00
        ]);

        // 5. Update patent status to Active
        $patent->update(['application_status' => 'Active']);

        // 6. Create application change record
        $statusChange = ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'old_value' => 'Pending',
            'new_value' => 'Active',
            'description' => 'Application status updated from Pending to Active',
            'added_by' => 1,
        ]);

        $this->assertDatabaseHas('pt_application_changes', [
            'patent_id' => $patent->id,
            'change_type' => 'status_update'
        ]);

        // 7. Process payment for filing fees
        $filingTransaction->update([
            'status' => 'paid',
            'bill_status' => 'billed',
            'paid_date' => Carbon::now(),
        ]);

        $this->assertDatabaseHas('pt_transactions', [
            'id' => $filingTransaction->id,
            'status' => 'paid'
        ]);

        // 8. Update patent status to Approved
        $patent->update(['application_status' => 'Approved']);

        // 9. Create another application change record
        $approvalChange = ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'old_value' => 'Active',
            'new_value' => 'Approved',
            'description' => 'Application approved by examiner',
            'added_by' => 1,
        ]);

        // 10. Process annual fee payment
        $annualFeeDeadline->update([
            'status' => 'paid',
            'paid_date' => Carbon::now(),
        ]);

        $this->assertDatabaseHas('pt_annual_fee_deadlines', [
            'id' => $annualFeeDeadline->id,
            'status' => 'paid'
        ]);

        // 11. Update patent's total annual fees paid
        $patent->update([
            'total_annual_fees_paid' => 2000.00,
            'last_annual_fee_paid_date' => Carbon::now(),
        ]);

        // Verify final state
        $this->assertDatabaseHas('pt_patent_tkts', [
            'id' => $patent->id,
            'application_status' => 'Approved',
            'total_annual_fees_paid' => 2000.00
        ]);
    }

    /** @test */
    public function it_can_handle_patent_abandonment_workflow()
    {
        // 1. Create patent in Pending status
        $patent = PatentTicketFactory::new()->create([
            'application_status' => 'Pending',
            'annual_fee_status' => 'pending',
        ]);

        // 2. Create annual fee deadline
        $annualFeeDeadline = AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->subDays(30), // Overdue
            'amount' => 2000.00,
            'status' => 'pending',
        ]);

        // 3. Mark deadline as overdue
        $annualFeeDeadline->update(['status' => 'overdue']);

        // 4. Create application change for abandonment
        $abandonmentChange = ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'old_value' => 'Pending',
            'new_value' => 'Abandoned',
            'description' => 'Application abandoned due to non-payment of annual fees',
            'added_by' => 1,
        ]);

        // 5. Update patent status to Abandoned
        $patent->update(['application_status' => 'Abandoned']);

        // 6. Cancel all pending annual fee deadlines
        $annualFeeDeadline->update([
            'status' => 'cancelled',
            'description' => 'Deadline cancelled due to patent abandonment',
        ]);

        // Verify final state
        $this->assertDatabaseHas('pt_patent_tkts', [
            'id' => $patent->id,
            'application_status' => 'Abandoned'
        ]);

        $this->assertDatabaseHas('pt_annual_fee_deadlines', [
            'id' => $annualFeeDeadline->id,
            'status' => 'cancelled'
        ]);
    }

    /** @test */
    public function it_can_handle_patent_renewal_workflow()
    {
        // 1. Create patent in Active status
        $patent = PatentTicketFactory::new()->create([
            'application_status' => 'Active',
            'annual_fee_year' => 2024,
            'total_annual_fees_paid' => 2000.00,
        ]);

        // 2. Create renewal transaction
        $renewalTransaction = PatentTransactionFactory::new()->create([
            'patent_id' => $patent->id,
            'transaction_type_id' => 2, // Renewal fee
            'amount' => 2500.00,
            'currency' => 'USD',
            'amount_usd' => 2500.00,
            'status' => 'pending',
            'bill_status' => 'not_billed',
        ]);

        // 3. Create new annual fee deadline for next year
        $newAnnualFeeDeadline = AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 2500.00,
            'status' => 'pending',
        ]);

        // 4. Process renewal payment
        $renewalTransaction->update([
            'status' => 'paid',
            'bill_status' => 'billed',
            'paid_date' => Carbon::now(),
        ]);

        // 5. Update patent's annual fee information
        $patent->update([
            'annual_fee_year' => 2025,
            'total_annual_fees_paid' => 4500.00, // Previous + renewal
            'last_annual_fee_paid_date' => Carbon::now(),
        ]);

        // 6. Create application change for renewal
        $renewalChange = ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'annual_fee_update',
            'old_value' => '2024',
            'new_value' => '2025',
            'description' => 'Patent renewed for 2025',
            'added_by' => 1,
        ]);

        // Verify final state
        $this->assertDatabaseHas('pt_patent_tkts', [
            'id' => $patent->id,
            'annual_fee_year' => 2025,
            'total_annual_fees_paid' => 4500.00
        ]);

        $this->assertDatabaseHas('pt_transactions', [
            'id' => $renewalTransaction->id,
            'status' => 'paid'
        ]);
    }

    /** @test */
    public function it_can_handle_patent_transfer_workflow()
    {
        // 1. Create patent with original associate
        $patent = PatentTicketFactory::new()->create([
            'associate_id' => 1,
            'application_status' => 'Active',
        ]);

        // 2. Create transfer transaction
        $transferTransaction = PatentTransactionFactory::new()->create([
            'patent_id' => $patent->id,
            'transaction_type_id' => 3, // Transfer fee
            'amount' => 300.00,
            'currency' => 'USD',
            'amount_usd' => 300.00,
            'status' => 'pending',
            'bill_status' => 'not_billed',
        ]);

        // 3. Update patent's associate
        $patent->update(['associate_id' => 2]);

        // 4. Create application change for transfer
        $transferChange = ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'associate_change',
            'old_value' => '1',
            'new_value' => '2',
            'description' => 'Patent transferred from Associate 1 to Associate 2',
            'added_by' => 1,
        ]);

        // 5. Process transfer payment
        $transferTransaction->update([
            'status' => 'paid',
            'bill_status' => 'billed',
            'paid_date' => Carbon::now(),
        ]);

        // Verify final state
        $this->assertDatabaseHas('pt_patent_tkts', [
            'id' => $patent->id,
            'associate_id' => 2
        ]);

        $this->assertDatabaseHas('pt_application_changes', [
            'patent_id' => $patent->id,
            'change_type' => 'associate_change'
        ]);
    }

    /** @test */
    public function it_can_handle_patent_amendment_workflow()
    {
        // 1. Create patent in Active status
        $patent = PatentTicketFactory::new()->create([
            'application_status' => 'Active',
            'application_title' => 'Original Patent Title',
        ]);

        // 2. Create amendment transaction
        $amendmentTransaction = PatentTransactionFactory::new()->create([
            'patent_id' => $patent->id,
            'transaction_type_id' => 4, // Amendment fee
            'amount' => 200.00,
            'currency' => 'USD',
            'amount_usd' => 200.00,
            'status' => 'pending',
            'bill_status' => 'not_billed',
        ]);

        // 3. Update patent title
        $patent->update(['application_title' => 'Amended Patent Title']);

        // 4. Create application change for title amendment
        $titleChange = ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'title_change',
            'old_value' => 'Original Patent Title',
            'new_value' => 'Amended Patent Title',
            'description' => 'Patent title amended',
            'added_by' => 1,
        ]);

        // 5. Process amendment payment
        $amendmentTransaction->update([
            'status' => 'paid',
            'bill_status' => 'billed',
            'paid_date' => Carbon::now(),
        ]);

        // Verify final state
        $this->assertDatabaseHas('pt_patent_tkts', [
            'id' => $patent->id,
            'application_title' => 'Amended Patent Title'
        ]);

        $this->assertDatabaseHas('pt_application_changes', [
            'patent_id' => $patent->id,
            'change_type' => 'title_change'
        ]);
    }

    /** @test */
    public function it_can_handle_patent_opposition_workflow()
    {
        // 1. Create patent in Approved status
        $patent = PatentTicketFactory::new()->create([
            'application_status' => 'Approved',
        ]);

        // 2. Create opposition transaction
        $oppositionTransaction = PatentTransactionFactory::new()->create([
            'patent_id' => $patent->id,
            'transaction_type_id' => 5, // Opposition fee
            'amount' => 500.00,
            'currency' => 'USD',
            'amount_usd' => 500.00,
            'status' => 'pending',
            'bill_status' => 'not_billed',
        ]);

        // 3. Update patent status to Under Opposition
        $patent->update(['application_status' => 'Under Opposition']);

        // 4. Create application change for opposition
        $oppositionChange = ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'old_value' => 'Approved',
            'new_value' => 'Under Opposition',
            'description' => 'Patent opposed by third party',
            'added_by' => 1,
        ]);

        // 5. Process opposition payment
        $oppositionTransaction->update([
            'status' => 'paid',
            'bill_status' => 'billed',
            'paid_date' => Carbon::now(),
        ]);

        // 6. Resolve opposition - update status back to Approved
        $patent->update(['application_status' => 'Approved']);

        // 7. Create application change for opposition resolution
        $resolutionChange = ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'old_value' => 'Under Opposition',
            'new_value' => 'Approved',
            'description' => 'Opposition resolved in favor of patent holder',
            'added_by' => 1,
        ]);

        // Verify final state
        $this->assertDatabaseHas('pt_patent_tkts', [
            'id' => $patent->id,
            'application_status' => 'Approved'
        ]);

        $this->assertDatabaseHas('pt_application_changes', [
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'new_value' => 'Approved'
        ]);
    }

    /** @test */
    public function it_can_handle_patent_licensing_workflow()
    {
        // 1. Create patent in Approved status
        $patent = PatentTicketFactory::new()->create([
            'application_status' => 'Approved',
        ]);

        // 2. Create licensing transaction
        $licensingTransaction = PatentTransactionFactory::new()->create([
            'patent_id' => $patent->id,
            'transaction_type_id' => 6, // Licensing fee
            'amount' => 1000.00,
            'currency' => 'USD',
            'amount_usd' => 1000.00,
            'status' => 'pending',
            'bill_status' => 'not_billed',
        ]);

        // 3. Update patent status to Licensed
        $patent->update(['application_status' => 'Licensed']);

        // 4. Create application change for licensing
        $licensingChange = ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'old_value' => 'Approved',
            'new_value' => 'Licensed',
            'description' => 'Patent licensed to third party',
            'added_by' => 1,
        ]);

        // 5. Process licensing payment
        $licensingTransaction->update([
            'status' => 'paid',
            'bill_status' => 'billed',
            'paid_date' => Carbon::now(),
        ]);

        // Verify final state
        $this->assertDatabaseHas('pt_patent_tkts', [
            'id' => $patent->id,
            'application_status' => 'Licensed'
        ]);

        $this->assertDatabaseHas('pt_transactions', [
            'id' => $licensingTransaction->id,
            'status' => 'paid'
        ]);
    }

    /** @test */
    public function it_can_handle_patent_expiration_workflow()
    {
        // 1. Create patent in Approved status
        $patent = PatentTicketFactory::new()->create([
            'application_status' => 'Approved',
            'annual_fee_year' => 2024,
        ]);

        // 2. Create final annual fee deadline
        $finalAnnualFeeDeadline = AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->subDays(30), // Overdue
            'amount' => 2000.00,
            'status' => 'overdue',
        ]);

        // 3. Update patent status to Expired
        $patent->update(['application_status' => 'Expired']);

        // 4. Create application change for expiration
        $expirationChange = ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'old_value' => 'Approved',
            'new_value' => 'Expired',
            'description' => 'Patent expired due to non-payment of annual fees',
            'added_by' => 1,
        ]);

        // 5. Mark final annual fee deadline as expired
        $finalAnnualFeeDeadline->update([
            'status' => 'expired',
            'description' => 'Deadline expired - patent no longer valid',
        ]);

        // Verify final state
        $this->assertDatabaseHas('pt_patent_tkts', [
            'id' => $patent->id,
            'application_status' => 'Expired'
        ]);

        $this->assertDatabaseHas('pt_annual_fee_deadlines', [
            'id' => $finalAnnualFeeDeadline->id,
            'status' => 'expired'
        ]);
    }

    /** @test */
    public function it_can_handle_patent_restoration_workflow()
    {
        // 1. Create expired patent
        $patent = PatentTicketFactory::new()->create([
            'application_status' => 'Expired',
        ]);

        // 2. Create restoration transaction
        $restorationTransaction = PatentTransactionFactory::new()->create([
            'patent_id' => $patent->id,
            'transaction_type_id' => 7, // Restoration fee
            'amount' => 1000.00,
            'currency' => 'USD',
            'amount_usd' => 1000.00,
            'status' => 'pending',
            'bill_status' => 'not_billed',
        ]);

        // 3. Process restoration payment
        $restorationTransaction->update([
            'status' => 'paid',
            'bill_status' => 'billed',
            'paid_date' => Carbon::now(),
        ]);

        // 4. Update patent status to Active
        $patent->update(['application_status' => 'Active']);

        // 5. Create application change for restoration
        $restorationChange = ApplicationChange::create([
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'old_value' => 'Expired',
            'new_value' => 'Active',
            'description' => 'Patent restored after payment of restoration fees',
            'added_by' => 1,
        ]);

        // 6. Create new annual fee deadline
        $newAnnualFeeDeadline = AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 2000.00,
            'status' => 'pending',
        ]);

        // Verify final state
        $this->assertDatabaseHas('pt_patent_tkts', [
            'id' => $patent->id,
            'application_status' => 'Active'
        ]);

        $this->assertDatabaseHas('pt_application_changes', [
            'patent_id' => $patent->id,
            'change_type' => 'status_update',
            'new_value' => 'Active'
        ]);
    }
}
