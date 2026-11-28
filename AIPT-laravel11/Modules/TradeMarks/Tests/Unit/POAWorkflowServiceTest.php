<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Entities\POATemplate;
use Modules\TradeMarks\Services\POAWorkflowService;
use Tests\TestCase;

class POAWorkflowServiceTest extends TestCase
{
    public function test_it_builds_validation_rules_for_template_variables(): void
    {
        $template = new POATemplate([
            'template_content' => '{client_name} {trademark_name}',
        ]);

        $this->assertSame([
            'variables.client_name' => 'required',
            'variables.trademark_name' => 'required',
        ], (new POAWorkflowService())->getRequiredVariableRules($template));
    }

    public function test_it_renders_template_variables(): void
    {
        $template = new POATemplate([
            'template_content' => 'I, {client_name}, appoint {associate_name}.',
        ]);

        $rendered = (new POAWorkflowService())->renderTemplate($template, [
            'client_name' => 'Acme',
            'associate_name' => 'Agent',
        ]);

        $this->assertSame('I, Acme, appoint Agent.', $rendered);
    }
}
