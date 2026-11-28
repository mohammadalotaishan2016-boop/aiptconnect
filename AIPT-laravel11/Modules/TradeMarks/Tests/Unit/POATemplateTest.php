<?php

namespace Modules\TradeMarks\Tests\Unit;

use Tests\TestCase;
use Modules\TradeMarks\Entities\POATemplate;
use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class POATemplateTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_extract_variables_from_template_content()
    {
        $template = POATemplate::factory()->create([
            'template_content' => 'I, {client_name}, authorize {associate_name} for {trademark_name} on {date}',
        ]);

        $variables = $template->extractVariables();

        $this->assertContains('client_name', $variables);
        $this->assertContains('associate_name', $variables);
        $this->assertContains('trademark_name', $variables);
        $this->assertContains('date', $variables);
        $this->assertCount(4, $variables);
    }

    /** @test */
    public function it_returns_empty_array_when_no_variables()
    {
        $template = POATemplate::factory()->create([
            'template_content' => 'This is a simple template without variables',
        ]);

        $variables = $template->extractVariables();

        $this->assertEmpty($variables);
    }

    /** @test */
    public function it_can_render_template_with_variables()
    {
        $template = POATemplate::factory()->create([
            'template_content' => 'Hello {name}, your trademark is {trademark}',
        ]);

        $rendered = $template->renderTemplate([
            'name' => 'John Doe',
            'trademark' => 'Brand X',
        ]);

        $this->assertEquals('Hello John Doe, your trademark is Brand X', $rendered);
    }

    /** @test */
    public function it_leaves_unreplaced_variables_as_is()
    {
        $template = POATemplate::factory()->create([
            'template_content' => '{name} and {company}',
        ]);

        $rendered = $template->renderTemplate([
            'name' => 'John',
        ]);

        $this->assertEquals('John and {company}', $rendered);
    }

    /** @test */
    public function it_belongs_to_a_country()
    {
        $country = Country::factory()->create();
        $template = POATemplate::factory()->create(['country_id' => $country->id]);

        $this->assertInstanceOf(Country::class, $template->country);
        $this->assertEquals($country->id, $template->country->id);
    }

    /** @test */
    public function it_belongs_to_a_creator()
    {
        $user = User::factory()->create();
        $template = POATemplate::factory()->create(['added_by' => $user->id]);

        $this->assertInstanceOf(User::class, $template->creator);
        $this->assertEquals($user->id, $template->creator->id);
    }

    /** @test */
    public function it_has_many_signatures()
    {
        $template = POATemplate::factory()->create();
        
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $template->signatures());
    }

    /** @test */
    public function it_can_get_templates_by_country()
    {
        $country = Country::factory()->create();
        POATemplate::factory()->count(3)->create([
            'country_id' => $country->id,
            'is_active' => true,
        ]);
        POATemplate::factory()->count(2)->create([
            'country_id' => $country->id,
            'is_active' => false,
        ]);

        $templates = POATemplate::getByCountry($country->id);

        $this->assertCount(3, $templates);
    }

    /** @test */
    public function it_casts_available_variables_to_array()
    {
        $template = POATemplate::factory()->create([
            'available_variables' => ['var1', 'var2', 'var3'],
        ]);

        $this->assertIsArray($template->available_variables);
        $this->assertCount(3, $template->available_variables);
    }

    /** @test */
    public function it_casts_is_active_to_boolean()
    {
        $template = POATemplate::factory()->create(['is_active' => 1]);

        $this->assertIsBool($template->is_active);
        $this->assertTrue($template->is_active);
    }

    /** @test */
    public function it_casts_requires_signature_to_boolean()
    {
        $template = POATemplate::factory()->create(['requires_signature' => 1]);

        $this->assertIsBool($template->requires_signature);
        $this->assertTrue($template->requires_signature);
    }

    /** @test */
    public function it_handles_complex_html_content()
    {
        $content = '<h1>{title}</h1><p>{description}</p><ul><li>{item1}</li></ul>';
        $template = POATemplate::factory()->create(['template_content' => $content]);

        $variables = $template->extractVariables();

        $this->assertContains('title', $variables);
        $this->assertContains('description', $variables);
        $this->assertContains('item1', $variables);
    }

    /** @test */
    public function it_handles_duplicate_variables()
    {
        $template = POATemplate::factory()->create([
            'template_content' => '{name} and {name} again',
        ]);

        $variables = $template->extractVariables();

        $this->assertCount(1, $variables);
        $this->assertContains('name', $variables);
    }
}






