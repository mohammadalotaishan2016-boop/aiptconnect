<?php

namespace Modules\FeeManagement\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Entities\OfficialFee;
use Modules\FeeManagement\Entities\AttorneyFee;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class FeeSchedulePreviewTest extends TestCase
{
    use DatabaseTransactions;

    protected $countryId;
    protected $otherCountryId;
    protected $category;
    protected $registration;
    protected $legalization;

    protected function setUp(): void
    {
        parent::setUp();
        config(['access_control.enabled' => false]);
        $this->withoutMiddleware([
            \App\Http\Middleware\VerifyCsrfToken::class,
            \App\Http\Middleware\RestrictAccess::class,
        ]);

        Permission::findOrCreate('feemanagement-reports-view');
        Permission::findOrCreate('feemanagement-reports-export');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->countryId = DB::table('pt_countries')->insertGetId(['name' => 'Honduras Test', 'code' => 'HNT']);
        $this->otherCountryId = DB::table('pt_countries')->insertGetId(['name' => 'Other Test', 'code' => 'OTT']);

        $this->category = FeeCategory::create(['name' => 'Trademark Test', 'code' => 'TM_TEST', 'type' => 'both']);

        $this->registration = FeeType::create([
            'category_id' => $this->category->id, 'name' => 'Trademark Registration in Honduras', 'code' => 'TM_REG', 'classification' => 'both',
        ]);
        $this->legalization = FeeType::create([
            'category_id' => $this->category->id, 'name' => 'Local legalization of the POA', 'code' => 'POA_LEG', 'classification' => 'attorney',
        ]);

        $this->officialFee($this->registration, 275);
        $this->officialFee($this->legalization, 55);
        $this->attorneyFee($this->legalization, 75);
    }

    protected function tearDown(): void
    {
        // Fee tables may be MyISAM, which DatabaseTransactions cannot roll back.
        $feeTypeIds = DB::table('fee_types')->where('category_id', $this->category->id)->pluck('id');
        DB::table('official_fees')->whereIn('fee_type_id', $feeTypeIds)->delete();
        DB::table('attorney_fees')->whereIn('fee_type_id', $feeTypeIds)->delete();
        DB::table('fee_types')->whereIn('id', $feeTypeIds)->delete();
        DB::table('fee_categories')->where('id', $this->category->id)->delete();

        parent::tearDown();
    }

    private function officialFee(FeeType $feeType, $amount, array $overrides = [])
    {
        return OfficialFee::create(array_merge([
            'fee_type_id' => $feeType->id,
            'country_id' => $this->countryId,
            'base_amount' => $amount,
            'currency' => 'USD',
            'exchange_rate' => 3.75,
            'effective_from' => now()->subMonth(),
            'status' => 'active',
        ], $overrides));
    }

    private function attorneyFee(FeeType $feeType, $amount, array $overrides = [])
    {
        return AttorneyFee::create(array_merge([
            'fee_type_id' => $feeType->id,
            'country_id' => $this->countryId,
            'pricing_model' => 'fixed',
            'base_amount' => $amount,
            'currency' => 'USD',
            'exchange_rate' => 3.75,
            'effective_from' => now()->subMonth(),
            'status' => 'active',
        ], $overrides));
    }

    private function userWith(array $permissions)
    {
        $user = User::factory()->create(['status' => 1]);
        $user->givePermissionTo($permissions);

        return $user;
    }

    private function previewUrl(array $params = [])
    {
        return route('feemanagement.reports.fee-schedule', array_merge([
            'country_id' => $this->countryId,
            'category_id' => $this->category->id,
        ], $params));
    }

    /** @test */
    public function user_without_reports_view_gets_403()
    {
        $this->actingAs($this->userWith([]))
            ->get($this->previewUrl())
            ->assertForbidden();
    }

    /** @test */
    public function it_lists_every_procedure_with_a_current_fee_for_the_country_and_category()
    {
        $expired = FeeType::create(['category_id' => $this->category->id, 'name' => 'Expired Procedure', 'code' => 'EXP']);
        $this->officialFee($expired, 10, ['effective_from' => now()->subYear(), 'effective_to' => now()->subMonth()]);

        $draftOnly = FeeType::create(['category_id' => $this->category->id, 'name' => 'Draft Procedure', 'code' => 'DRF']);
        $this->officialFee($draftOnly, 10, ['status' => 'draft']);

        $elsewhere = FeeType::create(['category_id' => $this->category->id, 'name' => 'Elsewhere Procedure', 'code' => 'ELS']);
        $this->officialFee($elsewhere, 10, ['country_id' => $this->otherCountryId]);

        $inactive = FeeType::create(['category_id' => $this->category->id, 'name' => 'Inactive Procedure', 'code' => 'INA', 'is_active' => false]);
        $this->officialFee($inactive, 10);

        $this->actingAs($this->userWith(['feemanagement-reports-view']))
            ->get($this->previewUrl())
            ->assertOk()
            ->assertSeeInOrder(['Local legalization of the POA', 'Trademark Registration in Honduras'])
            ->assertViewHas('rows', function ($rows) {
                return $rows->pluck('feeType.name')->all() === ['Local legalization of the POA', 'Trademark Registration in Honduras'];
            });
    }

    /** @test */
    public function each_procedure_is_one_row_with_official_and_attorney_usd_side_by_side()
    {
        $response = $this->actingAs($this->userWith(['feemanagement-reports-view']))
            ->get($this->previewUrl())
            ->assertOk();

        $rows = $response->viewData('rows')->keyBy('feeType.id');

        // Official 275 USD and no attorney fee: 275 | blank
        $this->assertSame(275.0, $rows[$this->registration->id]->officialUsd);
        $this->assertNull($rows[$this->registration->id]->attorneyUsd);
        // Official 55 USD and attorney 75 USD: 55 | 75
        $this->assertSame(55.0, $rows[$this->legalization->id]->officialUsd);
        $this->assertSame(75.0, $rows[$this->legalization->id]->attorneyUsd);
        // Total starts blank
        $this->assertNull($rows[$this->registration->id]->totalUsd);
        $this->assertNull($rows[$this->legalization->id]->totalUsd);

        $html = preg_replace('/\s+/', ' ', $response->getContent());
        $this->assertMatchesRegularExpression('/<td class="procedure-cell">Trademark Registration in Honduras<\/td> <td class="official-cell">US\$ 275<\/td> <td class="attorney-cell"><input [^>]*value=""[^>]*><\/td> <td class="total-cell"><\/td>/', $html);
        $this->assertMatchesRegularExpression('/<td class="official-cell">US\$ 55<\/td> <td class="attorney-cell"><input [^>]*value="US\$ 75"[^>]*><\/td> <td class="total-cell"><\/td>/', $html);
        $this->assertStringNotContainsString('Trademark Registration in Honduras — Honduras Test', $html);
    }

    /** @test */
    public function the_sheet_has_the_four_column_header_the_unit_row_and_one_body_row_per_procedure()
    {
        $html = $this->actingAs($this->userWith(['feemanagement-reports-view']))
            ->get($this->previewUrl())
            ->assertOk()
            ->getContent();
        $html = preg_replace('/\s+/', ' ', $html);

        $this->assertStringContainsString('<th class="procedure-col">Procedure</th> <th>Official Fees</th> <th>Attorney Fees</th> <th>Total (US$)</th>', $html);

        $unit = '<th class="billing-unit">&quot;per mark per class&quot;</th>';
        $this->assertStringContainsString('<tr class="unit-row"> <th></th> ' . $unit . ' ' . $unit . ' ' . $unit . ' </tr>', $html);
        $this->assertSame(2, substr_count($html, '<tr data-fee-type-id='));
        $this->assertSame(2, substr_count($html, 'class="attorney-input"'));
    }

    /** @test */
    public function action_buttons_and_the_unit_field_sit_outside_the_table_and_are_hidden_from_print()
    {
        $html = $this->actingAs($this->userWith(['feemanagement-reports-view', 'feemanagement-reports-export']))
            ->get($this->previewUrl())
            ->assertOk()
            ->getContent();

        $table = substr($html, strpos($html, '<table class="quotation-table">'));
        $table = substr($table, 0, strpos($table, '</table>'));

        $this->assertStringNotContainsString('<button', $table);
        $this->assertStringNotContainsString('billing_unit', $table);
        $this->assertMatchesRegularExpression('/<div class="d-flex gap-2 no-print">.*Print.*Download PDF.*Reset.*<\/div>/s', $html);
        $this->assertMatchesRegularExpression('/<div class="row mb-3 no-print">.*id="billing_unit"/s', $html);
    }

    /** @test */
    public function the_pdf_defaults_the_billing_unit_when_none_is_sent()
    {
        $this->assertSame('per mark per class', $this->pdfViewData([])['billingUnit']);
    }

    /** @test */
    public function the_pdf_uses_the_billing_unit_typed_on_the_preview()
    {
        $this->assertSame('per application', $this->pdfViewData(['billing_unit' => 'per application'])['billingUnit']);
    }

    /** @test */
    public function the_pdf_keeps_a_cleared_billing_unit_blank()
    {
        $this->assertSame('', $this->pdfViewData(['billing_unit' => ''])['billingUnit']);
    }

    /** @test */
    public function the_pdf_table_has_no_inputs_and_shows_the_unit_in_quotes()
    {
        $html = view('feemanagement::reports.partials.fee-schedule-table', [
            'rows' => collect(),
            'billingUnit' => 'per application',
        ])->render();

        $this->assertStringNotContainsString('<input', $html);
        $this->assertStringContainsString('"per application"', html_entity_decode($html));
    }

    /** @test */
    public function the_billing_unit_is_limited_to_100_characters()
    {
        $this->actingAs($this->userWith(['feemanagement-reports-export']))
            ->post(route('feemanagement.reports.fee-schedule.pdf'), $this->pdfPayload([
                'billing_unit' => str_repeat('a', 101),
            ]))
            ->assertSessionHasErrors('billing_unit');
    }

    /** @test */
    public function the_pdf_shows_the_posted_attorney_text_escaped_with_a_blank_total()
    {
        $html = $this->pdfHtml($this->pdfPayload([
            'rows' => [
                ['fee_type_id' => $this->legalization->id, 'official_amount' => '55', 'attorney_text' => 'Agent fees $75,00 <b>x</b>'],
            ],
        ]));
        $html = preg_replace('/\s+/', ' ', $html);

        $this->assertStringContainsString('<td class="official-cell">US$ 55</td> <td class="attorney-cell">Agent fees $75,00 &lt;b&gt;x&lt;/b&gt;</td> <td class="total-cell"></td>', $html);
        $this->assertSame(1, substr_count($html, '<tr data-fee-type-id='));
    }

    /** @test */
    public function the_pdf_has_no_print_or_reset_button()
    {
        $html = $this->pdfHtml($this->pdfPayload());

        $this->assertStringNotContainsString('<button', $html);
        $this->assertStringNotContainsString('Print', $html);
        $this->assertStringNotContainsString('Reset', $html);
    }

    /** @test */
    public function the_pdf_file_name_uses_the_country_code_and_date()
    {
        $this->actingAs($this->userWith(['feemanagement-reports-export']))
            ->post(route('feemanagement.reports.fee-schedule.pdf'), $this->pdfPayload())
            ->assertOk()
            ->assertDownload('fee-schedule-HNT-' . now()->format('Y-m-d') . '.pdf');
    }

    /** @test */
    public function the_pdf_rejects_a_changed_official_amount_with_422()
    {
        $this->actingAs($this->userWith(['feemanagement-reports-export']))
            ->post(route('feemanagement.reports.fee-schedule.pdf'), $this->pdfPayload([
                'rows' => [
                    ['fee_type_id' => $this->legalization->id, 'official_amount' => '56', 'attorney_text' => '75'],
                ],
            ]))
            ->assertStatus(422);
    }

    /** @test */
    public function the_pdf_rejects_a_cleared_official_amount_with_422()
    {
        $this->actingAs($this->userWith(['feemanagement-reports-export']))
            ->post(route('feemanagement.reports.fee-schedule.pdf'), $this->pdfPayload([
                'rows' => [
                    ['fee_type_id' => $this->legalization->id, 'official_amount' => '', 'attorney_text' => '75'],
                ],
            ]))
            ->assertStatus(422);
    }

    /** @test */
    public function the_pdf_rejects_a_procedure_outside_the_catalog_with_422()
    {
        $otherCategory = FeeCategory::create(['name' => 'Other Category Test', 'code' => 'OTH_TEST', 'type' => 'both']);
        $foreign = FeeType::create(['category_id' => $otherCategory->id, 'name' => 'Foreign Procedure', 'code' => 'FOREIGN']);
        $this->officialFee($foreign, 10);

        $response = $this->actingAs($this->userWith(['feemanagement-reports-export']))
            ->post(route('feemanagement.reports.fee-schedule.pdf'), $this->pdfPayload([
                'rows' => [
                    ['fee_type_id' => $foreign->id, 'official_amount' => '10', 'attorney_text' => ''],
                ],
            ]));

        DB::table('official_fees')->where('fee_type_id', $foreign->id)->delete();
        DB::table('fee_types')->where('id', $foreign->id)->delete();
        DB::table('fee_categories')->where('id', $otherCategory->id)->delete();

        $response->assertStatus(422);
    }

    /** @test */
    public function an_empty_schedule_cannot_be_downloaded()
    {
        $this->actingAs($this->userWith(['feemanagement-reports-export']))
            ->post(route('feemanagement.reports.fee-schedule.pdf'), $this->pdfPayload(['rows' => []]))
            ->assertSessionHasErrors('rows');
    }

    /** @test */
    public function an_empty_schedule_offers_no_print_or_pdf_action()
    {
        $this->actingAs($this->userWith(['feemanagement-reports-view', 'feemanagement-reports-export']))
            ->get($this->previewUrl(['country_id' => $this->otherCountryId]))
            ->assertOk()
            ->assertDontSee('id="printSheet"', false)
            ->assertDontSee('id="schedulePdfForm"', false);
    }

    /** @test */
    public function the_preview_form_posts_every_row_and_print_has_its_own_button()
    {
        $html = $this->actingAs($this->userWith(['feemanagement-reports-view', 'feemanagement-reports-export']))
            ->get($this->previewUrl())
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('id="printSheet"', $html);
        $this->assertStringNotContainsString('onclick="window.print()"', $html);
        // Rows are ordered by name: legalization first.
        $this->assertStringContainsString('name="rows[0][fee_type_id]" value="' . $this->legalization->id . '"', $html);
        $this->assertStringContainsString('name="rows[0][official_amount]" value="55"', $html);
        $this->assertStringContainsString('name="rows[1][fee_type_id]" value="' . $this->registration->id . '"', $html);
        $this->assertSame(2, preg_match_all('/name="rows\[\d\]\[attorney_text\]" form="schedulePdfForm"/', $html));
    }

    /** @test */
    public function downloading_an_edited_pdf_leaves_the_fee_tables_unchanged()
    {
        $snapshot = fn () => [
            DB::table('official_fees')->whereIn('fee_type_id', [$this->registration->id, $this->legalization->id])->orderBy('id')->get()->toArray(),
            DB::table('attorney_fees')->whereIn('fee_type_id', [$this->registration->id, $this->legalization->id])->orderBy('id')->get()->toArray(),
        ];
        $before = $snapshot();

        $this->actingAs($this->userWith(['feemanagement-reports-export']))
            ->post(route('feemanagement.reports.fee-schedule.pdf'), $this->pdfPayload([
                'rows' => [
                    ['fee_type_id' => $this->legalization->id, 'official_amount' => '55', 'attorney_text' => 'Agent fees $75,00'],
                ],
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertEquals($before, $snapshot());
    }

    /** @test */
    public function an_edited_pdf_leaves_the_attorney_fee_status_and_approval_and_fee_histories_unchanged()
    {
        $approvedAt = now()->subDay()->startOfSecond();
        DB::table('attorney_fees')->where('fee_type_id', $this->legalization->id)->update(['approved_at' => $approvedAt]);

        $fee = fn () => DB::table('attorney_fees')->where('fee_type_id', $this->legalization->id)->first();
        $before = $fee();
        $historiesBefore = DB::table('fee_histories')->count();

        $this->actingAs($this->userWith(['feemanagement-reports-export']))
            ->post(route('feemanagement.reports.fee-schedule.pdf'), $this->pdfPayload([
                'rows' => [
                    ['fee_type_id' => $this->legalization->id, 'official_amount' => '55', 'attorney_text' => 'Agent fees $75,00'],
                ],
            ]))
            ->assertOk();

        $after = $fee();
        $this->assertSame('active', $after->status);
        $this->assertSame($before->status, $after->status);
        $this->assertEquals($before->base_amount, $after->base_amount);
        $this->assertEquals($approvedAt->toDateTimeString(), $after->approved_at);
        $this->assertSame($historiesBefore, DB::table('fee_histories')->count());
    }

    /** @test */
    public function a_view_only_user_gets_editable_attorney_cells_but_no_export_and_no_save()
    {
        $user = $this->userWith(['feemanagement-reports-view']);

        $html = $this->actingAs($user)
            ->get($this->previewUrl())
            ->assertOk()
            ->getContent();

        $this->assertSame(2, substr_count($html, 'class="attorney-input"'));
        $this->assertStringContainsString('data-catalog="US$ 75"', $html);
        $this->assertStringContainsString('id="resetSheet"', $html);
        $this->assertStringNotContainsString('id="schedulePdfForm"', $html);
        $this->assertStringNotContainsString('id="printSheet"', $html);
        $this->assertStringNotContainsString('attorney-fees/', substr($html, strpos($html, '<table class="quotation-table">')));

        $this->actingAs($user)
            ->post(route('feemanagement.reports.fee-schedule.pdf'), $this->pdfPayload())
            ->assertForbidden();
    }

    /** @test */
    public function official_cells_stay_read_only_and_totals_start_blank_on_the_preview()
    {
        $html = preg_replace('/\s+/', ' ', $this->actingAs($this->userWith(['feemanagement-reports-view']))
            ->get($this->previewUrl())
            ->assertOk()
            ->getContent());

        $this->assertStringContainsString('<td class="official-cell">US$ 55</td>', $html);
        $this->assertSame(2, substr_count($html, '<td class="total-cell"></td>'));
    }

    /**
     * @test
     * @dataProvider matchingTotals
     */
    public function the_pdf_shows_a_total_that_matches_a_plain_attorney_amount($attorneyText, $total, $shown)
    {
        $html = preg_replace('/\s+/', ' ', $this->pdfHtml($this->pdfPayload([
            'rows' => [
                ['fee_type_id' => $this->registration->id, 'official_amount' => '275', 'attorney_text' => $attorneyText, 'total_amount' => $total],
            ],
        ])));

        $this->assertStringContainsString('<td class="total-cell">' . $shown . '</td>', $html);
    }

    public static function matchingTotals(): array
    {
        return [
            'plain' => ['20', '295', 'US$ 295'],
            'two decimals' => ['75.00', '350', 'US$ 350'],
            'comma decimals' => ['75,50', '350.5', 'US$ 350.5'],
            'dollar sign' => ['$20', '295', 'US$ 295'],
            'prefilled format' => ['US$ 20', '295', 'US$ 295'],
        ];
    }

    /**
     * @test
     * @dataProvider mismatchedTotals
     */
    public function the_pdf_rejects_a_total_that_does_not_follow_the_rules($attorneyText, $total)
    {
        $this->actingAs($this->userWith(['feemanagement-reports-export']))
            ->post(route('feemanagement.reports.fee-schedule.pdf'), $this->pdfPayload([
                'rows' => [
                    ['fee_type_id' => $this->registration->id, 'official_amount' => '275', 'attorney_text' => $attorneyText, 'total_amount' => $total],
                ],
            ]))
            ->assertStatus(422);
    }

    public static function mismatchedTotals(): array
    {
        return [
            'wrong sum' => ['20', '300'],
            'note scraped for a number' => ['Agent fees $75,00', '350'],
            'blank attorney' => ['', '275'],
            'other currency' => ['€20', '295'],
            'ambiguous thousands' => ['1,000', '276'],
        ];
    }

    /** @test */
    public function a_blank_official_cannot_get_a_total()
    {
        $attorneyOnly = FeeType::create(['category_id' => $this->category->id, 'name' => 'Attorney Only', 'code' => 'ATT_ONLY']);
        $this->attorneyFee($attorneyOnly, 20);

        $this->actingAs($this->userWith(['feemanagement-reports-export']))
            ->post(route('feemanagement.reports.fee-schedule.pdf'), $this->pdfPayload([
                'rows' => [
                    ['fee_type_id' => $attorneyOnly->id, 'official_amount' => '', 'attorney_text' => '20', 'total_amount' => '20'],
                ],
            ]))
            ->assertStatus(422);
    }

    private function pdfPayload(array $overrides = []): array
    {
        return array_merge([
            'country_id' => $this->countryId,
            'category_id' => $this->category->id,
            'rows' => [
                ['fee_type_id' => $this->legalization->id, 'official_amount' => '55', 'attorney_text' => '75'],
                ['fee_type_id' => $this->registration->id, 'official_amount' => '275', 'attorney_text' => ''],
            ],
        ], $overrides);
    }

    private function pdfViewData(array $params): array
    {
        $data = [];
        View::composer('feemanagement::reports.fee-schedule-pdf', function ($view) use (&$data) {
            $data = $view->getData();
        });

        $this->actingAs($this->userWith(['feemanagement-reports-export']))
            ->post(route('feemanagement.reports.fee-schedule.pdf'), $this->pdfPayload($params))
            ->assertOk();

        return $data;
    }

    private function pdfHtml(array $payload): string
    {
        $data = [];
        View::composer('feemanagement::reports.fee-schedule-pdf', function ($view) use (&$data) {
            $data = $view->getData();
        });

        $this->actingAs($this->userWith(['feemanagement-reports-export']))
            ->post(route('feemanagement.reports.fee-schedule.pdf'), $payload)
            ->assertOk();

        return view('feemanagement::reports.fee-schedule-pdf', $data)->render();
    }

    /** @test */
    public function draft_and_expired_attorney_fees_leave_the_attorney_cell_blank()
    {
        $this->attorneyFee($this->registration, 500, ['status' => 'draft']);
        $this->attorneyFee($this->registration, 600, ['effective_from' => now()->subYear(), 'effective_to' => now()->subMonth()]);

        $row = $this->actingAs($this->userWith(['feemanagement-reports-view']))
            ->get($this->previewUrl())
            ->assertOk()
            ->viewData('rows')
            ->firstWhere('feeType.id', $this->registration->id);

        $this->assertSame(275.0, $row->officialUsd);
        $this->assertNull($row->attorneyFee);
        $this->assertNull($row->attorneyUsd);
    }

    /** @test */
    public function sar_amounts_are_converted_to_usd_at_the_fixed_rate()
    {
        $searchFee = FeeType::create(['category_id' => $this->category->id, 'name' => 'Search', 'code' => 'SRCH']);
        $official = $this->officialFee($searchFee, 100, ['currency' => 'SAR', 'exchange_rate' => 1]);
        $this->attorneyFee($searchFee, 1000, ['currency' => 'SAR', 'exchange_rate' => 1]);

        $row = $this->actingAs($this->userWith(['feemanagement-reports-view']))
            ->get($this->previewUrl())
            ->viewData('rows')
            ->firstWhere('feeType.id', $searchFee->id);

        // round(100 * 1 / 3.75, 2) and round(1000 * 1 / 3.75, 2)
        $this->assertSame(26.67, $row->officialUsd);
        $this->assertSame(266.67, $row->attorneyUsd);
        $this->assertSame($official->fresh()->amount_in_usd, $row->officialUsd);
        // The raw catalog amount stays available for the PDF endpoint.
        $this->assertEquals(100, $row->officialFee->base_amount);
        $this->assertSame('SAR', $row->officialFee->currency);
    }

    /** @test */
    public function the_latest_current_fee_wins_when_several_match()
    {
        $this->officialFee($this->registration, 300, ['effective_from' => now()->subDays(3)]);
        $this->officialFee($this->registration, 250, ['effective_from' => now()->subYear()]);
        $this->officialFee($this->registration, 999, ['effective_from' => now()->addMonth()]);
        $this->attorneyFee($this->legalization, 90, ['effective_from' => now()->subDays(2)]);
        $this->attorneyFee($this->legalization, 999, ['status' => 'draft', 'effective_from' => now()->subDay()]);

        $rows = $this->actingAs($this->userWith(['feemanagement-reports-view']))
            ->get($this->previewUrl())
            ->viewData('rows')
            ->keyBy('feeType.id');

        $this->assertCount(2, $rows);
        $this->assertSame(300.0, $rows[$this->registration->id]->officialUsd);
        $this->assertSame(90.0, $rows[$this->legalization->id]->attorneyUsd);
    }

    /** @test */
    public function it_limits_the_table_to_the_selected_procedures()
    {
        $this->actingAs($this->userWith(['feemanagement-reports-view']))
            ->get($this->previewUrl(['fee_type_ids' => [$this->legalization->id]]))
            ->assertOk()
            ->assertViewHas('rows', function ($rows) {
                return $rows->pluck('feeType.id')->all() === [$this->legalization->id];
            });
    }

    /** @test */
    public function it_shows_an_empty_state_when_nothing_is_current()
    {
        $this->actingAs($this->userWith(['feemanagement-reports-view']))
            ->get($this->previewUrl(['country_id' => $this->otherCountryId]))
            ->assertOk()
            ->assertSee('No current official or attorney fees for Other Test in Trademark Test.');
    }

    /** @test */
    public function it_requires_an_existing_country_and_active_category()
    {
        $this->category->update(['is_active' => false]);

        $this->actingAs($this->userWith(['feemanagement-reports-view']))
            ->get($this->previewUrl())
            ->assertSessionHasErrors('category_id');
    }

    /** @test */
    public function the_preview_and_pdf_do_not_write_fee_tables()
    {
        $writes = [];
        DB::listen(function ($query) use (&$writes) {
            if (preg_match('/^\s*(insert|update|delete|replace)\b.*\b(official_fees|attorney_fees)\b/i', $query->sql)) {
                $writes[] = $query->sql;
            }
        });

        $this->actingAs($this->userWith(['feemanagement-reports-view', 'feemanagement-reports-export']));
        $this->get($this->previewUrl())->assertOk();
        $this->post(route('feemanagement.reports.fee-schedule.pdf'), $this->pdfPayload())->assertOk();

        $this->assertSame([], $writes);
    }

    /** @test */
    public function pdf_download_requires_reports_export()
    {
        $this->actingAs($this->userWith(['feemanagement-reports-view']))
            ->post(route('feemanagement.reports.fee-schedule.pdf'), $this->pdfPayload())
            ->assertForbidden();
    }

    /** @test */
    public function pdf_download_returns_a_pdf()
    {
        $this->actingAs($this->userWith(['feemanagement-reports-export']))
            ->post(route('feemanagement.reports.fee-schedule.pdf'), $this->pdfPayload())
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
