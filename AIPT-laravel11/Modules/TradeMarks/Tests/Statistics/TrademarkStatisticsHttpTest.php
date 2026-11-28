<?php

namespace Modules\TradeMarks\Tests\Statistics;

use App\Exports\TrademarkStatisticsExport;
use App\Models\User;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Modules\TradeMarks\Support\TrademarkStatisticsLayout as Layout;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class TrademarkStatisticsHttpTest extends StatisticsTestCase
{
    private const VIEW = 'trademark-statistics-view';
    private const EXPORT = 'trademark-statistics-export';

    protected function setUp(): void
    {
        parent::setUp();

        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate(self::VIEW, 'web');
        Permission::findOrCreate(self::EXPORT, 'web');
    }

    private function user(array $permissions = []): User
    {
        static $n = 0;
        $n++;
        $id = $this->insert('users', [
            'name' => "Stats User {$n}",
            'username' => "stats_user_{$n}_" . uniqid(),
            'email' => "stats{$n}_" . uniqid() . '@example.test',
            'gender' => 'male',
            'password' => bcrypt('secret'),
            'status' => 1,
            'login_status' => 0,
        ]);
        $user = User::findOrFail($id);
        if ($permissions !== []) {
            $user->givePermissionTo($permissions);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    private function seedYear(): void
    {
        foreach ([2025, 2026] as $year) {
            foreach ([[self::KSA, self::FILING], [self::UAE, self::RENEWAL], [self::QA, self::FILING], [self::DZ, self::SEARCH], [self::UNMAPPED, self::FILING]] as $i => [$country, $procedure]) {
                $date = sprintf('%d-%02d-%02d', $year, $i + 1, 10 + $i);
                $ticket = $this->ticket(['country_id' => $country, 'procedure_id' => $procedure, 'received_date' => $date, 'filing_date' => $date, 'renewal_date' => $date, 'created_at' => $date . ' 09:00:00', 'updated_at' => $date . ' 09:00:00']);
                $this->filed($ticket, $date);
            }
        }
    }

    private function loadXlsx(string $path): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        return IOFactory::createReader('Xlsx')->load($path);
    }

    /** Row number of the "Total" row and its last used column value. */
    private function grandTotalOf(Worksheet $sheet): int
    {
        foreach ($sheet->getRowIterator() as $row) {
            $r = $row->getRowIndex();
            if ($sheet->getCell("A{$r}")->getValue() === 'Total' && $r > 3) {
                $last = $sheet->getHighestDataColumn($r);

                return (int) $sheet->getCell("{$last}{$r}")->getValue();
            }
        }
        $this->fail('No Total row on sheet ' . $sheet->getTitle());
    }

    // ------------------------------------------------------------ access

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('trademarks.statistics.index'))->assertRedirect(route('login'));
        $this->get(route('trademarks.statistics.export'))->assertRedirect(route('login'));
        $this->postJson(route('trademarks.statistics.assistant'), ['message' => 'total'])->assertUnauthorized();
    }

    public function test_users_without_permission_get_403(): void
    {
        $user = $this->user();

        $this->actingAs($user)->get(route('trademarks.statistics.index'))->assertForbidden();
        $this->actingAs($user)->get(route('trademarks.statistics.export'))->assertForbidden();
        $this->actingAs($user)->postJson(route('trademarks.statistics.assistant'), ['message' => 'total'])->assertForbidden();
    }

    public function test_unrelated_trademark_permissions_do_not_grant_access(): void
    {
        Permission::findOrCreate('trademark-list', 'web');
        $user = $this->user(['trademark-list']);

        $this->actingAs($user)->get(route('trademarks.statistics.index'))->assertForbidden();
    }

    public function test_view_permission_shows_the_page_without_export_buttons(): void
    {
        $this->seedYear();
        $user = $this->user([self::VIEW]);

        $response = $this->actingAs($user)->get(route('trademarks.statistics.index'));

        $response->assertOk()
            ->assertSee('Trademark Statistics')
            ->assertSee('id="tmChartTrend"', false)
            ->assertSee('id="tmChartTimeline"', false)
            ->assertSee('Key insights')
            ->assertSee('Ask Copilot')
            ->assertSee('id="tmBot"', false)
            ->assertDontSee('Export sheet')
            ->assertDontSee('Full workbook');
        $this->actingAs($user)->get(route('trademarks.statistics.export'))->assertForbidden();
    }

    public function test_export_permission_alone_allows_the_page_and_the_download(): void
    {
        $user = $this->user([self::EXPORT]);

        $this->actingAs($user)->get(route('trademarks.statistics.index', ['sheet' => 'local_filing']))->assertOk()->assertSee('Export sheet')->assertSee('Sheet PDF');
        $response = $this->actingAs($user)->get(route('trademarks.statistics.export', ['scope' => 'sheet', 'sheet' => 'local_filing']))->assertOk();
        $this->assertMatchesRegularExpression('/TM_Statistics_Local_Filing_\d{4}_Filing_Date_Status_Date_Filed_\d{8}_\d{6}\.xlsx/', $response->headers->get('content-disposition'));
    }

    public function test_general_sheet_is_not_exported(): void
    {
        $user = $this->user([self::EXPORT]);

        $this->actingAs($user)->get(route('trademarks.statistics.index'))
            ->assertOk()
            ->assertDontSee('Export sheet')
            ->assertDontSee('Sheet PDF')
            ->assertSee('Full workbook')
            ->assertSee('Workbook PDF');
        $this->actingAs($user)->get(route('trademarks.statistics.export', ['scope' => 'sheet', 'sheet' => 'general']))->assertNotFound();
        $this->actingAs($user)->get(route('trademarks.statistics.export', ['scope' => 'sheet', 'sheet' => 'general', 'format' => 'pdf']))->assertNotFound();
    }

    public function test_pdf_export_of_a_sheet_and_of_the_workbook(): void
    {
        $this->seedYear();
        $user = $this->user([self::EXPORT]);

        $sheet = $this->actingAs($user)->get(route('trademarks.statistics.export', ['scope' => 'sheet', 'sheet' => 'renewal', 'year' => 2026, 'format' => 'pdf']));
        $sheet->assertOk();
        $this->assertSame('application/pdf', $sheet->headers->get('content-type'));
        $this->assertMatchesRegularExpression('/TM_Statistics_Renewal_2026_Filing_Date_Status_Date_Filed_\d{8}_\d{6}\.pdf/', $sheet->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $sheet->getContent());

        $workbook = $this->actingAs($user)->get(route('trademarks.statistics.export', ['scope' => 'workbook', 'year' => 2026, 'format' => 'pdf']));
        $workbook->assertOk();
        $this->assertMatchesRegularExpression('/TM_Statistics_Workbook_2026_Filing_Date_Status_Date_Filed_\d{8}_\d{6}\.pdf/', $workbook->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $workbook->getContent());
    }

    public function test_pdf_layout_holds_every_export_sheet_and_splits_wide_sheets(): void
    {
        $this->seedYear();
        $reports = array_values($this->service()->buildWorkbook(2026, false, Layout::exportSheetKeys()));

        $html = view('trademarks::statistics.pdf', ['reports' => $reports, 'months' => Layout::MONTHS, 'columnsPerPage' => 40])->render();

        foreach ($reports as $report) {
            $this->assertStringNotContainsString(e($report['title']), $html, 'No title line');
            $this->assertStringContainsString('Procedures: ' . e($report['group_label']), $html);
        }
        $this->assertStringContainsString('Part 1 of', $html, 'Renewal lists every region and does not fit on one page');
    }

    public function test_permission_through_a_role_works(): void
    {
        $role = Role::findOrCreate('MangerTrademark', 'web');
        $role->givePermissionTo([self::VIEW, self::EXPORT]);
        $user = $this->user();
        $user->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($user->fresh())->get(route('trademarks.statistics.index'))->assertOk()->assertSee('Full workbook');
    }

    public function test_migration_creates_both_permissions_for_the_three_roles_only(): void
    {
        Permission::whereIn('name', [self::VIEW, self::EXPORT])->delete();
        foreach (['SuperAdmin', 'Super Admin', 'MangerTrademark', 'Lawyer'] as $name) {
            Role::findOrCreate($name, 'web');
        }
        $migration = require base_path('Modules/TradeMarks/Database/Migrations/2026_10_09_100001_create_trademark_statistics_permission.php');

        $migration->up();
        $migration->up();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertSame(1, Permission::where('name', self::VIEW)->count(), 'Running twice must not duplicate');
        foreach (['SuperAdmin', 'Super Admin', 'MangerTrademark'] as $name) {
            $this->assertTrue(Role::findByName($name, 'web')->hasPermissionTo(self::VIEW), $name);
            $this->assertTrue(Role::findByName($name, 'web')->hasPermissionTo(self::EXPORT), $name);
        }
        $this->assertFalse(Role::findByName('Lawyer', 'web')->hasPermissionTo(self::VIEW));

        $migration->down();
        $this->assertSame(0, Permission::whereIn('name', [self::VIEW, self::EXPORT])->count());
    }

    // ------------------------------------------------------------ rendering

    public function test_every_sheet_renders(): void
    {
        $this->seedYear();
        $user = $this->user([self::VIEW, self::EXPORT]);

        foreach (array_keys(Layout::sheets()) as $sheet) {
            foreach ([2026, 2025, 2027] as $year) {
                $response = $this->actingAs($user)->get(route('trademarks.statistics.index', ['sheet' => $sheet, 'year' => $year]));
                $response->assertOk();
                $response->assertSee(Layout::sheets()[$sheet]['label']);
                $response->assertDontSee(Layout::sheets()[$sheet]['title'] . ' - ' . $year);
            }
        }
    }

    public function test_empty_database_renders_the_empty_state(): void
    {
        $user = $this->user([self::VIEW]);

        $this->actingAs($user)->get(route('trademarks.statistics.index', ['hide_empty' => 1]))
            ->assertOk()
            ->assertSee('No trademarks match this selection')
            ->assertDontSee('id="tmChartTrend"', false);
    }

    public function test_empty_countries_are_hidden_by_default_and_can_be_shown(): void
    {
        $user = $this->user([self::VIEW]);

        $this->assertTrue($this->actingAs($user)->get(route('trademarks.statistics.index'))->viewData('filters')['hide_empty']);
        $this->assertFalse($this->actingAs($user)->get(route('trademarks.statistics.index', ['hide_empty' => 0]))->viewData('filters')['hide_empty']);
    }

    public function test_table_numbers_link_to_the_trademarks_behind_them(): void
    {
        $ticket = $this->ticket(['trademark_name' => 'Linked Mark', 'filing_date' => '2026-03-15']);
        $user = $this->user([self::VIEW]);

        $url = route('trademarks.statistics.records', ['sheet' => 'local_filing', 'year' => 2026, 'hide_empty' => 1, 'month' => 3, 'country' => self::KSA]);
        $this->actingAs($user)->get(route('trademarks.statistics.index', ['sheet' => 'local_filing', 'year' => 2026]))
            ->assertOk()
            ->assertSee(e($url), false);

        $this->actingAs($user)->get($url)
            ->assertOk()
            ->assertSee('Linked Mark')
            ->assertSee(route('trademarkstkts.show', $ticket) . '#details', false)
            ->assertSee('15 Mar 2026')
            ->assertSee('Filing Date');

        $this->actingAs($user)->get(route('trademarks.statistics.records', ['sheet' => 'local_filing', 'year' => 2026, 'month' => 4, 'country' => self::KSA]))
            ->assertOk()
            ->assertSee('No trademarks are counted in this number.');
    }

    public function test_records_page_needs_permission_and_valid_input(): void
    {
        $this->actingAs($this->user())->get(route('trademarks.statistics.records'))->assertForbidden();

        $user = $this->user([self::VIEW]);
        $this->actingAs($user)->get(route('trademarks.statistics.records', ['month' => 13]))->assertSessionHasErrors('month');
        $this->actingAs($user)->get(route('trademarks.statistics.records', ['country' => -1]))->assertSessionHasErrors('country');
    }

    public function test_page_numbers_match_the_service(): void
    {
        $this->seedYear();
        $user = $this->user([self::VIEW]);

        $response = $this->actingAs($user)->get(route('trademarks.statistics.index'));

        $response->assertOk();
        $report = $response->viewData('report');
        $this->assertSame(5, $report['grand_total'], '3 filings on Filing Date, 1 renewal and 1 search on their Filed Status Date');
        $this->assertSame($this->service()->buildSheet('general', 2026)['row_totals'], $report['row_totals']);
        $charts = $response->viewData('charts');
        $this->assertSame(5, array_sum(array_filter($charts['previous_total'], fn ($v) => $v !== null)));
    }

    public function test_html_and_script_in_data_are_escaped(): void
    {
        $this->insert('countries', ['id' => 9100, 'country_name' => 'Evil', 'code' => '<img src=x onerror=alert(1)>']);
        $this->ticket(['country_id' => 9100]);
        $user = $this->user([self::VIEW]);

        $content = $this->actingAs($user)->get(route('trademarks.statistics.index', ['year' => 2026]))->assertOk()->getContent();
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $content);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $content);

        $this->insert('procedures', ['id' => 6667, 'procedure_name' => '<b onmouseover=alert(2)>Evil</b>']);
        $this->filed($this->ticket(['procedure_id' => 6667]), '2026-02-01');

        $content = $this->actingAs($user)->get(route('trademarks.statistics.index', ['year' => 2026, 'sheet' => 'other_procedures']))->assertOk()->getContent();
        $this->assertStringNotContainsString('<b onmouseover=alert(2)>', $content);
        $this->assertStringContainsString('&lt;b onmouseover=alert(2)&gt;', $content);
    }

    // ------------------------------------------------------------ validation

    public function test_invalid_filters_are_rejected(): void
    {
        $user = $this->user([self::VIEW, self::EXPORT]);
        $cases = [
            ['sheet' => 'bogus'],
            ['sheet' => "general' OR 1=1 --"],
            ['sheet' => ['general']],
            ['year' => 'abc'],
            ['year' => 1989],
            ['year' => 2042],
            ['year' => '2026.5'],
            ['procedure' => -1],
            ['procedure' => 0],
            ['procedure' => 'abc'],
            ['hide_empty' => 'maybe'],
        ];

        foreach ($cases as $params) {
            foreach (['trademarks.statistics.index', 'trademarks.statistics.export'] as $route) {
                $response = $this->actingAs($user)->from('/home')->get(route($route, $params));
                $response->assertRedirect('/home');
                $response->assertSessionHasErrors(array_key_first($params));
            }
        }
    }

    public function test_boundary_years_are_accepted(): void
    {
        $user = $this->user([self::VIEW]);

        foreach ([1990, 2027, 2041] as $year) {
            $this->actingAs($user)->get(route('trademarks.statistics.index', ['year' => $year]))->assertOk()->assertViewHas('filters', fn ($f) => $f['year'] === $year);
        }
    }

    public function test_page_counts_on_filing_date_and_filed_status_date_and_ignores_old_date_bases(): void
    {
        $this->ticket(['filing_date' => '2026-02-10']);
        $this->filed($this->ticket(['procedure_id' => self::RENEWAL, 'renewal_date' => '2036-05-01', 'filing_date' => '2004-11-23']), '2026-05-01');
        $user = $this->user([self::VIEW]);

        foreach ([[], ['basis' => 'action'], ['basis' => 'creation']] as $params) {
            $response = $this->actingAs($user)->get(route('trademarks.statistics.index', $params));

            $response->assertOk();
            $this->assertSame(2, $response->viewData('report')['grand_total']);
            $response->assertSee('Filing Date / Status Date (Filed)');
            $response->assertDontSee('name="basis"', false);
        }
    }

    public function test_procedures_outside_the_sheet_or_unknown_are_ignored(): void
    {
        $this->filed($this->ticket(['procedure_id' => self::RENEWAL]), '2026-03-01');
        $user = $this->user([self::VIEW]);

        foreach ([['sheet' => 'local_filing', 'procedure' => self::RENEWAL], ['procedure' => 999999], ['procedure' => self::RENEWAL_DELETED]] as $params) {
            $this->actingAs($user)->get(route('trademarks.statistics.index', $params))
                ->assertOk()
                ->assertViewHas('filters', fn ($f) => $f['procedure'] === null);
        }

        $this->actingAs($user)->get(route('trademarks.statistics.index', ['sheet' => 'renewal', 'procedure' => self::RENEWAL]))
            ->assertOk()
            ->assertViewHas('filters', fn ($f) => $f['procedure'] === self::RENEWAL);
    }

    // ------------------------------------------------------------ export

    public function test_workbook_export_has_every_sheet_except_general_with_the_service_totals(): void
    {
        $this->seedYear();
        $user = $this->user([self::EXPORT]);

        $response = $this->actingAs($user)->get(route('trademarks.statistics.export', ['scope' => 'workbook', 'year' => 2026]));

        $response->assertOk();
        $this->assertMatchesRegularExpression('/TM_Statistics_Workbook_2026_Filing_Date_Status_Date_Filed_\d{8}_\d{6}\.xlsx/', $response->headers->get('content-disposition'));

        $book = $this->loadXlsx($response->baseResponse->getFile()->getPathname());
        $this->assertSame(['Local Filing', 'International Filing', 'Africa Filing', 'Renewal', 'Other Procedures'], $book->getSheetNames());

        $expected = $this->service()->buildWorkbook(2026, false, Layout::exportSheetKeys());
        foreach (array_values($expected) as $i => $report) {
            $this->assertSame($report['grand_total'], $this->grandTotalOf($book->getSheet($i)), $report['sheet_label']);
        }
    }

    public function test_sheet_export_writes_zero_for_past_months_and_blank_for_future_months(): void
    {
        $this->ticket(['country_id' => self::KSA, 'filing_date' => '2026-02-10']);
        $report = $this->service()->buildSheet('local_filing', 2026);

        $path = tempnam(sys_get_temp_dir(), 'tmstat') . '.xlsx';
        file_put_contents($path, Excel::raw(new TrademarkStatisticsExport([$report]), ExcelWriter::XLSX));
        $sheet = $this->loadXlsx($path)->getSheet(0);
        @unlink($path);

        $this->assertSame('Local Filing', $sheet->getTitle());
        $this->assertStringStartsWith('Dates: ', $sheet->getCell('A1')->getValue(), 'No title line above the table');
        $this->assertSame('Month', $sheet->getCell('A2')->getValue());
        $this->assertSame('KSA', $sheet->getCell('B2')->getValue());
        $this->assertSame('January', $sheet->getCell('A3')->getValue());
        $this->assertNotNull($sheet->getCell('B3')->getValue(), 'A past month with no records is written as 0, not blank');
        $this->assertEquals(0, $sheet->getCell('B3')->getValue());
        $this->assertEquals(1, $sheet->getCell('B4')->getValue());
        $this->assertNull($sheet->getCell('B13')->getValue(), 'November has not started: blank');
        $this->assertNotNull($sheet->getCell('C3')->getValue());
        $this->assertEquals(0, $sheet->getCell('C3')->getValue());
        $this->assertSame(1, $this->grandTotalOf($sheet));
    }

    public function test_sheet_export_respects_the_procedure_filter_and_hide_empty(): void
    {
        $this->filed($this->ticket(['procedure_id' => self::RENEWAL, 'country_id' => self::UAE]), '2026-03-15');
        $this->filed($this->ticket(['procedure_id' => self::RENEWAL_DELETED, 'country_id' => self::UAE]), '2026-03-15');
        $user = $this->user([self::EXPORT]);

        $response = $this->actingAs($user)->get(route('trademarks.statistics.export', [
            'scope' => 'sheet', 'sheet' => 'renewal', 'procedure' => self::RENEWAL, 'hide_empty' => 1,
        ]));

        $response->assertOk();
        $sheet = $this->loadXlsx($response->baseResponse->getFile()->getPathname())->getSheet(0);
        $this->assertSame('Renewal', $sheet->getTitle());
        $this->assertSame(1, $this->grandTotalOf($sheet));
        $this->assertSame('UAE', $sheet->getCell('B2')->getValue(), 'Only the non-empty country is listed');
    }

    public function test_export_of_an_empty_sheet_with_hidden_columns_still_opens(): void
    {
        $user = $this->user([self::EXPORT]);

        $response = $this->actingAs($user)->get(route('trademarks.statistics.export', ['scope' => 'workbook', 'hide_empty' => 1]));

        $response->assertOk();
        $book = $this->loadXlsx($response->baseResponse->getFile()->getPathname());
        $this->assertCount(5, $book->getSheetNames());
        foreach ($book->getAllSheets() as $sheet) {
            $this->assertSame(0, $this->grandTotalOf($sheet), $sheet->getTitle());
        }
    }

    public function test_assistant_answers_from_the_current_selection(): void
    {
        $this->seedYear();
        config(['trademarks.statistics_assistant.provider' => 'none']);
        $user = $this->user([self::VIEW]);

        $response = $this->actingAs($user)->postJson(route('trademarks.statistics.assistant'), [
            'message' => 'Top 5 countries',
            'sheet' => 'general',
            'year' => 2026,
        ]);

        $response->assertOk()->assertJsonPath('source', 'analyst');
        $this->assertStringContainsString('KSA', $response->json('reply'));

        $this->actingAs($user)->postJson(route('trademarks.statistics.assistant'), ['message' => str_repeat('x', 501)])
            ->assertStatus(422);
    }
}
