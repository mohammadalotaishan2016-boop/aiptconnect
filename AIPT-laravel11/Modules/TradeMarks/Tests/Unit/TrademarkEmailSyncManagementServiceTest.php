<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Services\EmailSync\TrademarkEmailSyncManagementService;
use Tests\TestCase;

class TrademarkEmailSyncManagementServiceTest extends TestCase
{
    private function makeService(): TrademarkEmailSyncManagementService
    {
        return new TrademarkEmailSyncManagementService(
            app(\Modules\TradeMarks\Services\EmailSync\MailInboxClientFactory::class),
            app(\Modules\TradeMarks\Services\EmailSync\TrademarkEmailSyncService::class),
            app(\Modules\TradeMarks\Services\EmailSync\TrademarkEmailApplicator::class)
        );
    }

    public function test_it_clears_previous_processing_results_when_reprocessing(): void
    {
        $attributes = $this->makeService()->reprocessingAttributes();

        $this->assertSame('pending', $attributes['processing_status']);
        $this->assertNull($attributes['error_message']);
        $this->assertNull($attributes['processed_at']);
        $this->assertNull($attributes['processed_by']);
        $this->assertNull($attributes['extracted_matches']);
        $this->assertNull($attributes['filing_no']);
        $this->assertNull($attributes['aiptref']);
        $this->assertNull($attributes['matched_by']);
        $this->assertNull($attributes['trademark_id']);
    }

    public function test_it_applies_defaults_and_creator_to_new_action_rules(): void
    {
        $attributes = $this->makeService()->ruleAttributes([
            'keyword' => 'registered',
            'match_type' => 'contains',
            'methode_id' => 7,
        ], 42);

        $this->assertSame([
            'keyword' => 'registered',
            'match_type' => 'contains',
            'methode_id' => 7,
            'procedure_id' => null,
            'priority' => 100,
            'is_active' => true,
            'notes' => null,
            'created_by' => 42,
        ], $attributes);
    }
}
