<?php

namespace Modules\TradeMarks\Tests\Feature;

use Tests\TestCase;

class TrademarkEmailSyncControllerTest extends TestCase
{
    public function test_it_requires_an_action_target_when_creating_a_rule(): void
    {
        $this->withoutMiddleware();

        $response = $this->from(route('trademarks.email-sync.rules'))
            ->post(route('trademarks.email-sync.rules.store'), [
                'keyword' => 'registered',
                'match_type' => 'contains',
            ]);

        $response->assertRedirect(route('trademarks.email-sync.rules'));
        $response->assertSessionHas('error', 'Select at least a status or a procedure for the rule.');
    }
}
