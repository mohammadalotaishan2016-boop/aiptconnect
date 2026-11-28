<?php

namespace Modules\POA\Tests\Unit;

use Modules\POA\Rules\ValidPoaSignatureData;
use PHPUnit\Framework\TestCase;

class ValidPoaSignatureDataTest extends TestCase
{
    protected ValidPoaSignatureData $rule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rule = new ValidPoaSignatureData();
    }

    public function test_rejects_empty_and_non_string(): void
    {
        $this->assertFalse($this->rule->passes('signature_data', ''));
        $this->assertFalse($this->rule->passes('signature_data', null));
        $this->assertFalse($this->rule->passes('signature_data', 123));
    }

    public function test_rejects_non_png_data_url(): void
    {
        $this->assertFalse($this->rule->passes('signature_data', 'data:image/jpeg;base64,AAAA'));
        $this->assertFalse($this->rule->passes('signature_data', 'not-a-data-url'));
        $this->assertFalse($this->rule->passes('signature_data', '<script>alert(1)</script>'));
    }

    public function test_rejects_invalid_base64_png_payload(): void
    {
        $this->assertFalse($this->rule->passes('signature_data', 'data:image/png;base64,@@@'));
        $this->assertFalse($this->rule->passes('signature_data', 'data:image/png;base64,'.base64_encode('not-a-png')));
    }

    public function test_accepts_minimal_valid_png(): void
    {
        // 1x1 transparent PNG
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );
        $this->assertNotFalse($png);
        $this->assertTrue(str_starts_with($png, "\x89PNG\r\n\x1a\n"));

        $dataUrl = 'data:image/png;base64,'.base64_encode($png);
        $this->assertTrue($this->rule->passes('signature_data', $dataUrl));
    }
}
