<?php

namespace Modules\TradeMarks\Tests\Unit;

use Tests\TestCase;
use Modules\TradeMarks\Entities\POASignature;
use Modules\TradeMarks\Entities\POATemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class POASignatureTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_generates_unique_reference()
    {
        $ref1 = POASignature::generateReference();
        $ref2 = POASignature::generateReference();

        $this->assertNotEquals($ref1, $ref2);
        $this->assertStringStartsWith('POA-', $ref1);
    }

    /** @test */
    public function it_belongs_to_a_template()
    {
        $template = POATemplate::factory()->create();
        $signature = POASignature::factory()->create(['poa_template_id' => $template->id]);

        $this->assertInstanceOf(POATemplate::class, $signature->template);
        $this->assertEquals($template->id, $signature->template->id);
    }

    /** @test */
    public function it_belongs_to_a_signer()
    {
        $user = User::factory()->create();
        $signature = POASignature::factory()->create(['signed_by' => $user->id]);

        $this->assertInstanceOf(User::class, $signature->signer);
        $this->assertEquals($user->id, $signature->signer->id);
    }

    /** @test */
    public function it_can_verify_with_correct_code()
    {
        $signature = POASignature::factory()->create([
            'verification_code' => 'ABC12345',
            'is_verified' => false,
        ]);

        $result = $signature->verify('ABC12345');

        $this->assertTrue($result);
        $this->assertTrue($signature->is_verified);
    }

    /** @test */
    public function it_fails_verification_with_wrong_code()
    {
        $signature = POASignature::factory()->create([
            'verification_code' => 'ABC12345',
            'is_verified' => false,
        ]);

        $result = $signature->verify('WRONG123');

        $this->assertFalse($result);
        $this->assertFalse($signature->is_verified);
    }

    /** @test */
    public function it_casts_variables_data_to_array()
    {
        $signature = POASignature::factory()->create([
            'variables_data' => ['name' => 'John', 'date' => '2025-11-05'],
        ]);

        $this->assertIsArray($signature->variables_data);
        $this->assertEquals('John', $signature->variables_data['name']);
    }

    /** @test */
    public function it_casts_signed_at_to_datetime()
    {
        $signature = POASignature::factory()->create();

        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $signature->signed_at);
    }

    /** @test */
    public function it_stores_signer_metadata()
    {
        $signature = POASignature::factory()->create([
            'signer_name' => 'Jane Doe',
            'signer_email' => 'jane@example.com',
            'signer_ip' => '192.168.1.1',
        ]);

        $this->assertEquals('Jane Doe', $signature->signer_name);
        $this->assertEquals('jane@example.com', $signature->signer_email);
        $this->assertEquals('192.168.1.1', $signature->signer_ip);
    }
}






