<?php

namespace Modules\HR\Tests\Feature;

use Illuminate\Support\ViewErrorBag;
use Modules\HR\Entities\LeaveType;
use Modules\HR\Entities\Recruitment;
use Tests\TestCase;

/**
 * HR text that an editor can store must not be inserted as HTML.
 */
class HrViewEscapingTest extends TestCase
{
    private const PAYLOAD = '<script>alert(1)</script>';

    public function test_leave_type_descriptions_are_text_in_the_request_form(): void
    {
        $type = new LeaveType([
            'code' => 'xss',
            'name_en' => 'XSS Type',
            'name_ar' => 'نوع',
            'category' => 'standard',
            'balance_mode' => 'policy',
            'description_en' => self::PAYLOAD,
            'description_ar' => self::PAYLOAD,
            'requires_attachment' => false,
        ]);

        view()->share('errors', new ViewErrorBag());

        $html = view('hr::leaves._form', [
            'leaveTypes' => ['standard' => collect([$type])],
            'leaveBalance' => [
                'annual' => [
                    'year' => 2026,
                    'monthly_rate' => 1,
                    'tier' => 'standard',
                    'available' => 0,
                    'entitlement' => 0,
                    'carried_over' => 0,
                    'used' => 0,
                    'pending' => 0,
                    'casual_available' => 0,
                    'casual_cap' => 0,
                    'expiring_at_year_end' => 0,
                ],
                'compensatory' => ['granted' => 0, 'available' => 0],
            ],
        ])->render();
        $script = file_get_contents(base_path('Modules/HR/Resources/views/leaves/_form.blade.php'));

        $this->assertStringNotContainsString(self::PAYLOAD, $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('strong.textContent', $script);
        $this->assertStringContainsString('arabic.textContent', $script);
        $this->assertStringNotContainsString("info.innerHTML = '<strong>'", $script);
    }

    public function test_position_skill_and_benefit_chips_are_not_built_from_html(): void
    {
        $source = file_get_contents(base_path('Modules/HR/Resources/views/positions/edit.blade.php'));

        $this->assertStringNotContainsString('skillBadge.innerHTML', $source);
        $this->assertStringNotContainsString('benefitBadge.innerHTML', $source);
        $this->assertStringContainsString('skillInput.value = skill.trim()', $source);
        $this->assertStringContainsString('benefitInput.value = benefit.trim()', $source);
    }

    public function test_recruitment_priority_badge_escapes_the_stored_value(): void
    {
        $html = (new Recruitment())->forceFill(['priority' => self::PAYLOAD])->priority_badge;

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('class="badge bg-secondary"', $html);
    }
}
