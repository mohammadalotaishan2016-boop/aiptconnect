<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Requirements (Summernote HTML) can no longer run script for their viewers. Before, the show page printed them raw
 * inside a JavaScript template literal (a backtick, ${…} or </script> broke out) and the edit page raw inside the
 * <textarea>. Now the HTML is cleaned on save and on display (App\Support\HtmlSanitizer, HTMLPurifier) and handed to
 * JavaScript with @json; the formatting stays.
 *
 * Runs inside a rolled-back transaction (li_requirments, li_countries, li_procedures, users are InnoDB).
 * Never add RefreshDatabase here.
 */
class RequirementXssTest extends TestCase
{
    /** Breaks out of the old template literal / <textarea>, plus script that innerHTML would run. */
    private const ATTACK = '`</script><script>alert(1)</script><img src="x" onerror="alert(2)">${alert(3)}'
        . '<a href="javascript:alert(4)">link</a></textarea><script>alert(5)</script><b>bold</b>';

    private int $countryId;

    private int $procedureId;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = $this->makeUser();
        foreach (['litigation-requirements-create', 'litigation-requirements-view', 'litigation-requirements-edit',
            'litigation-requirements-result'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);

        $this->countryId = (int) DB::table('li_countries')->insertGetId(['name' => 'Testland', 'code' => 'TL']);
        $this->procedureId = (int) DB::table('li_procedures')->insertGetId(['procedure_name' => 'Procedure ' . uniqid(), 'created_at' => now()]);
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        parent::tearDown();
    }

    public function test_saving_cleans_the_html(): void
    {
        $this->post('/litigation/requirments/store', $this->form(self::ATTACK))->assertRedirect();
        $id = (int) DB::table('li_requirments')->where('country_id', $this->countryId)->value('id');
        $this->assertSafeHtml(DB::table('li_requirments')->where('id', $id)->value('Requirements'));

        $this->put("/litigation/requirments/update/$id", $this->form('<i>edited</i>' . self::ATTACK))->assertRedirect();
        $saved = DB::table('li_requirments')->where('id', $id)->value('Requirements');
        $this->assertSafeHtml($saved);
        $this->assertStringContainsString('<i>edited</i>', $saved);
    }

    public function test_show_and_result_pages_are_safe_also_for_rows_saved_before_the_fix(): void
    {
        // written straight to the table: what an attacker could have saved before the fix
        $id = $this->oldRow(self::ATTACK);

        $pages = [
            'show' => "/litigation/requirments/show/$id",
            'result' => "/litigation/requirments/result?procedures={$this->procedureId}&countries={$this->countryId}",
        ];
        foreach ($pages as $page => $url) {
            $html = $this->get($url)->assertOk()->getContent();

            foreach (['alert(1)', 'alert(2)', 'alert(4)', 'alert(5)', 'onerror', 'javascript:'] as $bad) {
                $this->assertStringNotContainsString($bad, $html, "$page page still has $bad");
            }
            // the content reaches JavaScript as one JSON string: "<" is <, so nothing closes the <script>
            $this->assertMatchesRegularExpression('/const data = ".*\\\\u003Cb\\\\u003Ebold\\\\u003C\\\\\/b\\\\u003E.*";/', $html, $page);
            $this->assertStringNotContainsString('const data = `', $html, $page);
        }
    }

    public function test_edit_page_textarea_holds_clean_escaped_html(): void
    {
        $id = $this->oldRow(self::ATTACK);

        $html = $this->get("/litigation/requirments/edit/$id")->assertOk()->getContent();

        preg_match('/<textarea id="summernote" name="Requirements">(.*?)<\/textarea>/s', $html, $match);
        $this->assertNotEmpty($match, 'the editor textarea is there and closes once');
        $this->assertStringContainsString('&lt;b&gt;bold&lt;/b&gt;', $match[1]);
        foreach (['alert(1)', 'alert(2)', 'alert(5)', 'onerror', '<script'] as $bad) {
            $this->assertStringNotContainsString($bad, $match[1]);
        }
    }

    public function test_formatting_is_kept(): void
    {
        $image = imagecreatetruecolor(2, 2);
        ob_start();
        imagepng($image);
        $png = base64_encode(ob_get_clean());

        $content = '<p><b>bold</b> <i>italic</i> <u>underline</u></p><ul><li>one</li></ul><ol><li>first</li></ol>'
            . '<table><tbody><tr><td>cell</td></tr></tbody></table><span style="color: red;">red</span>'
            . '<a href="https://example.com" target="_blank">site</a><img src="data:image/png;base64,' . $png . '" />';

        $this->post('/litigation/requirments/store', $this->form($content))->assertRedirect();
        $saved = DB::table('li_requirments')->where('country_id', $this->countryId)->value('Requirements');

        foreach (['<b>bold</b>', '<i>italic</i>', '<u>underline</u>', '<ul><li>one</li></ul>', '<ol><li>first</li></ol>',
            // HTMLPurifier writes colours as hex: "color: red" is kept as "color:#FF0000"
            '<td>cell</td>', 'color:#FF0000;', 'href="https://example.com"', 'target="_blank"', 'src="data:image/png;base64,'] as $kept) {
            $this->assertStringContainsString($kept, $saved);
        }
    }

    private function assertSafeHtml(string $html): void
    {
        foreach (['<script', 'onerror', 'javascript:', '</textarea'] as $bad) {
            $this->assertStringNotContainsString($bad, $html);
        }
        $this->assertStringContainsString('<b>bold</b>', $html);
    }

    private function form(string $requirements): array
    {
        return ['procedure_id' => $this->procedureId, 'country_id' => $this->countryId, 'Requirements' => $requirements];
    }

    private function oldRow(string $requirements): int
    {
        return (int) DB::table('li_requirments')->insertGetId([
            'Requirements' => $requirements, 'country_id' => $this->countryId, 'procedure_id' => $this->procedureId,
        ]);
    }

    private function makeUser(): User
    {
        $key = str_replace('.', '', uniqid('', true));

        return User::find(DB::table('users')->insertGetId([
            'name' => 'Litigation Tester', 'username' => 'li_' . $key, 'gender' => 'male',
            'email' => 'li_' . $key . '@example.test', 'password' => bcrypt('secret'),
            'role_id' => 13, 'department_id' => 8, 'status' => 1, 'login_status' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]));
    }
}
