<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * A case AIPT ref is unique: the index li_cases_aiptref_unique, and the validation in CasesController@store / update.
 * A trademark made from the case modal (CasesController@createTrademark) is linked by case_id only, never by looking
 * the case up by its AIPT ref.
 * Needs the migration add_unique_index_to_li_cases_aiptref.
 * Runs inside a rolled-back transaction (every table written here is InnoDB). Never add RefreshDatabase here.
 */
class CaseAiptrefUniqueTest extends TestCase
{
    private const MESSAGE = 'This AIPT Ref is already used by another case.';

    private User $user;

    /** trademark logos written to public/TradeMarksLogo, removed in tearDown */
    private array $logos = [];

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->user = $this->makeUser();
        foreach (['litigation-cases-list', 'litigation-cases-create', 'litigation-cases-edit'] as $permission) {
            $this->user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($this->user);
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        foreach ($this->logos as $logo) {
            @unlink($logo);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        parent::tearDown();
    }

    public function test_the_database_refuses_a_second_case_with_the_same_aiptref(): void
    {
        $aiptref = $this->aiptref($this->makeCase());

        $this->expectException(QueryException::class);
        $this->makeCase(['aiptref' => $aiptref]);
    }

    public function test_cases_without_an_aiptref_do_not_clash(): void
    {
        $first = $this->makeCase(['aiptref' => null]);
        $second = $this->makeCase(['aiptref' => null]);

        $this->assertNotSame($first, $second);
    }

    public function test_adding_a_case_with_a_used_aiptref_shows_a_clear_message(): void
    {
        $aiptref = $this->aiptref($this->makeCase());

        $this->from('/litigation/cases/create')
            ->post('/litigation/cases/store', ['aiptref' => $aiptref, 'type' => 1, 'Title' => 'Second case'])
            ->assertRedirect('/litigation/cases/create')
            ->assertSessionHasErrors(['aiptref' => self::MESSAGE]);

        $this->assertSame(1, DB::table('li_cases')->where('aiptref', $aiptref)->count());
    }

    public function test_the_aiptref_of_a_trashed_case_stays_reserved(): void
    {
        $caseId = $this->makeCase(['deleted_at' => now(), 'deleted_by' => $this->user->id]);

        $this->from('/litigation/cases/create')
            ->post('/litigation/cases/store', ['aiptref' => $this->aiptref($caseId), 'type' => 1])
            ->assertSessionHasErrors(['aiptref' => self::MESSAGE]);
    }

    public function test_adding_a_case_with_a_new_aiptref_still_works(): void
    {
        $aiptref = 'LI-' . uniqid();

        $this->from('/litigation/cases/create')
            ->post('/litigation/cases/store', ['aiptref' => $aiptref, 'type' => 1, 'Title' => 'New case'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('litigation.cases.index'));

        $this->assertSame(1, DB::table('li_cases')->where('aiptref', $aiptref)->count());
    }

    public function test_editing_a_case_to_another_cases_aiptref_shows_a_clear_message(): void
    {
        $taken = $this->aiptref($this->makeCase());
        $caseId = $this->makeCase();
        $own = $this->aiptref($caseId);

        $this->from('/litigation/cases/edit/' . $caseId)
            ->put('/litigation/cases/update/' . $caseId, ['aiptref' => $taken, 'type' => 2])
            ->assertRedirect('/litigation/cases/edit/' . $caseId)
            ->assertSessionHasErrors(['aiptref' => self::MESSAGE]);

        $this->assertSame($own, $this->aiptref($caseId));
    }

    public function test_saving_a_case_with_its_own_aiptref_is_allowed(): void
    {
        $caseId = $this->makeCase();

        $this->from('/litigation/cases/edit/' . $caseId)
            ->put('/litigation/cases/update/' . $caseId, ['aiptref' => $this->aiptref($caseId), 'type' => 2, 'Title' => 'Updated'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('litigation.cases.index'));

        $this->assertSame('Updated', DB::table('li_cases')->where('id', $caseId)->value('title'));
    }

    public function test_a_trademark_sent_without_case_id_is_not_linked_by_aiptref(): void
    {
        $caseId = $this->makeCase();

        $response = $this->post('/litigation/cases/create-trademark', $this->trademarkData(['case_aiptref' => $this->aiptref($caseId)]));
        $this->rememberLogo($response->json('trademark_id'));

        $response->assertOk()->assertJson(['success' => true, 'case_id' => null]);
        $this->assertSame(0, DB::table('li_cases_ids')->where('case_id', $caseId)->count());
    }

    public function test_a_trademark_sent_with_case_id_is_linked_to_that_case(): void
    {
        $caseId = $this->makeCase();

        $response = $this->post('/litigation/cases/create-trademark', $this->trademarkData([
            'case_aiptref' => $this->aiptref($caseId), 'case_id' => $caseId,
        ]));
        $trademarkId = $response->json('trademark_id');
        $this->rememberLogo($trademarkId);

        $response->assertOk()->assertJson(['success' => true, 'case_id' => $caseId]);
        $this->assertTrue(DB::table('li_cases_ids')
            ->where(['case_id' => $caseId, 'id_tkt' => $trademarkId, 'type' => 2])
            ->exists());
    }

    private function makeUser(): User
    {
        $key = str_replace('.', '', uniqid('', true));

        return User::find(DB::table('users')->insertGetId([
            'name' => 'Litigation Tester ' . $key, 'username' => 'li_' . $key, 'gender' => 'male',
            'email' => 'li_' . $key . '@example.test', 'password' => bcrypt('secret'),
            'role_id' => 13, 'department_id' => 8, 'status' => 1, 'login_status' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]));
    }

    private function makeCase(array $attributes = []): int
    {
        return (int) DB::table('li_cases')->insertGetId($attributes + [
            'aiptref' => 'LI-' . uniqid(), 'title' => 'Case ' . uniqid(), 'department' => 2, 'status' => 'Open',
            'added_by' => $this->user->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function aiptref(int $caseId): ?string
    {
        return DB::table('li_cases')->where('id', $caseId)->value('aiptref');
    }

    /** the trademark modal fields, with a new client */
    private function trademarkData(array $extra): array
    {
        return $extra + [
            'trademark_aiptref' => 'TM-' . uniqid(), 'trademark_name' => 'Mark ' . uniqid(),
            'trademark_logo' => UploadedFile::fake()->image('logo.png'),
            'create_new_client' => '1', 'new_client_name' => 'Client ' . uniqid(),
        ];
    }

    private function rememberLogo($trademarkId): void
    {
        $this->logos[] = public_path('TradeMarksLogo/trademark_' . $trademarkId . '.png');
    }
}
