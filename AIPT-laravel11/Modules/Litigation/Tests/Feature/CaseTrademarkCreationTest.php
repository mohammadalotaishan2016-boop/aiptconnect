<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Modules\Litigation\Http\Controllers\CasesController;
use Modules\Litigation\Services\LitigationTrademarkService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Trademark creation from the Litigation cases screens (LitigationTrademarkService): the case form
 * ("outside trademark case", store()) and the AJAX create-trademark modal (createTrademark()).
 * The first tests were written against the original controller, so they pin the old behaviour, also where the two flows differ.
 * Runs inside a rolled-back transaction (every table written here is InnoDB). Never add RefreshDatabase here.
 * Logos moved into public/ are deleted in tearDown.
 */
class CaseTrademarkCreationTest extends TestCase
{
    private const AJAX = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

    private User $user;

    /** files the tests moved into public/, deleted in tearDown */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->user = $this->makeUser();
        $this->user->givePermissionTo(Permission::findOrCreate('litigation-cases-create', 'web'));
        $this->actingAs($this->user);
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        foreach ($this->files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        parent::tearDown();
    }

    // ---- case form: store() with the outside trademark ----

    public function test_store_case_with_outside_trademark_and_existing_client(): void
    {
        $liClient = $this->makeLiClient();
        $country = $this->countryPair();
        $aiptref = 'LI-' . uniqid();
        $tmRef = 'TM-' . uniqid();

        $this->post('/litigation/cases/store', [
            'aiptref' => $aiptref, 'type' => 2,
            'is_outside_trademark_case' => '1', 'has_trademark_data' => '1',
            'trademark_aiptref' => $tmRef, 'trademark_name' => 'Mark', 'trademark_logo' => $this->logo(),
            'trademark_existing_client_id' => $liClient->id, 'trademark_class' => '25',
            'trademark_country_id' => $country->li_id ?? null,
        ])->assertSessionHasNoErrors()->assertRedirect(route('litigation.cases.index'));

        $case = DB::table('li_cases')->where('aiptref', $aiptref)->first();
        $tm = DB::table('trade_mark_tickets')->where('aiptref', $tmRef)->first();
        $this->assertNotNull($case);
        $this->assertNotNull($tm);
        $this->files[] = public_path('TradeMarksLogo/' . $tm->img_paths);

        // auto-approved, created by the user, logo stored as trademark_<id>.<ext>
        $this->assertSame('approved', $tm->approval_status);
        $this->assertSame($this->user->id, (int) $tm->approved_by);
        $this->assertSame($this->user->id, (int) $tm->added_by);
        $this->assertSame($this->user->id, (int) $tm->assigned_to);
        $this->assertSame('25', (string) $tm->class);
        $this->assertSame('trademark_' . $tm->id . '.png', $tm->img_paths);
        $this->assertFileExists(public_path('TradeMarksLogo/' . $tm->img_paths));
        if ($country) {
            $this->assertSame((int) $country->id, (int) $tm->country_id);
        }

        // main client synced by name; the case got the li client because the form had none
        $this->assertSame(
            (int) DB::table('clients')->where('client_name', $liClient->client_name)->value('id'),
            (int) $tm->client_id
        );
        $this->assertSame((int) $liClient->id, (int) $case->client_id);

        // linked to the case (type 2) with updated_at
        $link = DB::table('li_cases_ids')->where('case_id', $case->id)->where('id_tkt', $tm->id)->where('type', 2)->first();
        $this->assertNotNull($link);
        $this->assertNotNull($link->updated_at);
    }

    public function test_store_case_with_trademark_and_new_opponent(): void
    {
        $aiptref = 'LI-' . uniqid();
        $opponentName = 'Opponent ' . uniqid();

        $this->post('/litigation/cases/store', $this->storeTrademarkFields($aiptref, [
            'trademark_has_opponent_trademark' => '1', 'trademark_opponent_trademark_option' => 'new',
            'trademark_new_opponent_name' => $opponentName, 'trademark_new_opponent_logo' => $this->logo(),
        ]))->assertSessionHasNoErrors()->assertRedirect(route('litigation.cases.index'));

        $case = DB::table('li_cases')->where('aiptref', $aiptref)->first();
        $tmId = DB::table('li_cases_ids')->where('case_id', $case->id)->where('type', 2)->value('id_tkt');
        $this->files[] = public_path('TradeMarksLogo/' . DB::table('trade_mark_tickets')->where('id', $tmId)->value('img_paths'));
        $opponent = DB::table('li_opponent_trademarks')->where('opponent_name', $opponentName)->first();
        $this->assertNotNull($opponent);
        $this->files[] = getcwd() . '/public/OpponentImages/' . $opponent->logo_path;

        $this->assertSame((int) $case->id, (int) $opponent->case_id);
        $this->assertSame((int) $tmId, (int) $opponent->related_trademark_id);
        $this->assertSame($this->user->id, (int) $opponent->assigned_to);
        $this->assertNotNull($opponent->updated_at);
        $this->assertFileExists(getcwd() . '/public/OpponentImages/' . $opponent->logo_path);
    }

    public function test_store_case_with_trademark_and_existing_opponent(): void
    {
        $aiptref = 'LI-' . uniqid();
        $opponentId = $this->makeOpponent();

        $this->post('/litigation/cases/store', $this->storeTrademarkFields($aiptref, [
            'trademark_has_opponent_trademark' => '1', 'trademark_opponent_trademark_option' => 'existing',
            'trademark_opponent_trademark_id' => $opponentId,
        ]))->assertSessionHasNoErrors()->assertRedirect(route('litigation.cases.index'));

        $case = DB::table('li_cases')->where('aiptref', $aiptref)->first();
        $tmId = DB::table('li_cases_ids')->where('case_id', $case->id)->where('type', 2)->value('id_tkt');
        $this->files[] = public_path('TradeMarksLogo/' . DB::table('trade_mark_tickets')->where('id', $tmId)->value('img_paths'));
        $opponent = DB::table('li_opponent_trademarks')->where('id', $opponentId)->first();

        // the case form sets BOTH the case and the trademark on the existing opponent
        $this->assertSame((int) $case->id, (int) $opponent->case_id);
        $this->assertSame((int) $tmId, (int) $opponent->related_trademark_id);
    }

    public function test_store_with_invalid_trademark_rolls_back_the_case(): void
    {
        $aiptref = 'LI-' . uniqid();

        $response = $this->from('/litigation/cases/add')->post('/litigation/cases/store', [
            'aiptref' => $aiptref, 'type' => 2,
            'is_outside_trademark_case' => '1', 'has_trademark_data' => '1',
            'trademark_aiptref' => 'TM-' . uniqid(),
        ]);

        // the trademark validation error comes back as a flash "error", not as field errors
        $response->assertRedirect('/litigation/cases/add');
        $this->assertStringStartsWith('The case was not saved because the trademark could not be created.', session('error'));
        $this->assertDatabaseMissing('li_cases', ['aiptref' => $aiptref]);
    }

    // ---- AJAX modal: createTrademark() ----

    public function test_create_trademark_ajax_linked_by_case_id(): void
    {
        $caseId = $this->makeCase();
        $tmRef = 'TM-' . uniqid();

        $response = $this->withHeaders(self::AJAX)->post('/litigation/cases/create-trademark', [
            'trademark_aiptref' => $tmRef, 'trademark_name' => 'Mark', 'trademark_logo' => $this->logo(),
            'case_aiptref' => $this->aiptref($caseId), 'case_id' => $caseId,
            'existing_client_id' => $this->makeLiClient()->id,
        ]);

        $tm = DB::table('trade_mark_tickets')->where('aiptref', $tmRef)->first();
        $this->assertNotNull($tm);
        $this->files[] = public_path('TradeMarksLogo/' . $tm->img_paths);

        $response->assertOk()->assertJson([
            'success' => true,
            'message' => 'Trademark created successfully and linked to case',
            'trademark_id' => $tm->id,
        ]);
        $this->assertSame((string) $caseId, (string) $response->json('case_id'));
        $this->assertSame('approved', $tm->approval_status);
        $this->assertSame('trademark_' . $tm->id . '.png', $tm->img_paths);

        // the AJAX flow links without updated_at
        $link = DB::table('li_cases_ids')->where('case_id', $caseId)->where('id_tkt', $tm->id)->where('type', 2)->first();
        $this->assertNotNull($link);
        $this->assertNull($link->updated_at);
    }

    /** an AIPT ref is not a reliable key: only case_id links the trademark */
    public function test_create_trademark_ajax_does_not_link_by_aiptref(): void
    {
        $caseId = $this->makeCase();
        $tmRef = 'TM-' . uniqid();

        $response = $this->withHeaders(self::AJAX)->post('/litigation/cases/create-trademark', [
            'trademark_aiptref' => $tmRef, 'trademark_name' => 'Mark', 'trademark_logo' => $this->logo(),
            'case_aiptref' => $this->aiptref($caseId),
            'existing_client_id' => $this->makeLiClient()->id,
        ]);

        $tm = DB::table('trade_mark_tickets')->where('aiptref', $tmRef)->first();
        $this->files[] = public_path('TradeMarksLogo/' . $tm->img_paths);

        $response->assertOk()->assertJson(['success' => true, 'case_id' => null]);
        $this->assertDatabaseMissing('li_cases_ids', ['case_id' => $caseId, 'id_tkt' => $tm->id, 'type' => 2]);
    }

    public function test_create_trademark_ajax_without_a_case(): void
    {
        $tmRef = 'TM-' . uniqid();

        $response = $this->withHeaders(self::AJAX)->post('/litigation/cases/create-trademark', [
            'trademark_aiptref' => $tmRef, 'trademark_name' => 'Mark', 'trademark_logo' => $this->logo(),
            'case_aiptref' => 'NO-CASE-' . uniqid(),
            'existing_client_id' => $this->makeLiClient()->id,
        ]);

        $tm = DB::table('trade_mark_tickets')->where('aiptref', $tmRef)->first();
        $this->files[] = public_path('TradeMarksLogo/' . $tm->img_paths);

        $response->assertOk()->assertJson([
            'success' => true,
            'message' => 'Trademark created successfully. It will be linked to the case when the case is created.',
            'case_id' => null,
        ]);
        $this->assertDatabaseMissing('li_cases_ids', ['id_tkt' => $tm->id, 'type' => 2]);
    }

    public function test_create_trademark_ajax_validation_error(): void
    {
        $this->withHeaders(self::AJAX)->post('/litigation/cases/create-trademark', ['trademark_aiptref' => 'TM-' . uniqid()])
            ->assertStatus(422)
            ->assertJson(['success' => false, 'message' => 'Validation failed'])
            ->assertJsonValidationErrors(['trademark_name', 'trademark_logo', 'case_aiptref']);
    }

    public function test_create_trademark_ajax_unknown_client(): void
    {
        $tmRef = 'TM-' . uniqid();

        $this->withHeaders(self::AJAX)->post('/litigation/cases/create-trademark', [
            'trademark_aiptref' => $tmRef, 'trademark_name' => 'Mark', 'trademark_logo' => $this->logo(),
            'case_aiptref' => 'X', 'existing_client_id' => (int) DB::table('li_clients')->max('id') + 1000,
        ])->assertStatus(400)->assertExactJson(['success' => false, 'message' => 'Selected client not found']);

        $this->assertDatabaseMissing('trade_mark_tickets', ['aiptref' => $tmRef]);
    }

    public function test_create_trademark_ajax_existing_opponent_gets_only_the_trademark(): void
    {
        $caseId = $this->makeCase();
        $opponentId = $this->makeOpponent();
        $tmRef = 'TM-' . uniqid();

        $this->withHeaders(self::AJAX)->post('/litigation/cases/create-trademark', [
            'trademark_aiptref' => $tmRef, 'trademark_name' => 'Mark', 'trademark_logo' => $this->logo(),
            'case_aiptref' => $this->aiptref($caseId), 'case_id' => $caseId,
            'existing_client_id' => $this->makeLiClient()->id,
            'has_opponent_trademark' => '1', 'opponent_trademark_option' => 'existing', 'opponent_trademark_id' => $opponentId,
        ])->assertOk()->assertJson(['success' => true]);

        $tm = DB::table('trade_mark_tickets')->where('aiptref', $tmRef)->first();
        $this->files[] = public_path('TradeMarksLogo/' . $tm->img_paths);
        $opponent = DB::table('li_opponent_trademarks')->where('id', $opponentId)->first();

        // unlike the case form, the AJAX flow does NOT set case_id on an existing opponent
        $this->assertSame((int) $tm->id, (int) $opponent->related_trademark_id);
        $this->assertNull($opponent->case_id);
    }

    public function test_create_trademark_ajax_new_client_and_new_opponent(): void
    {
        $caseId = $this->makeCase();
        $tmRef = 'TM-' . uniqid();
        $clientName = 'Client ' . uniqid();
        $opponentName = 'Opponent ' . uniqid();

        $this->withHeaders(self::AJAX)->post('/litigation/cases/create-trademark', [
            'trademark_aiptref' => $tmRef, 'trademark_name' => 'Mark', 'trademark_logo' => $this->logo(),
            'case_aiptref' => $this->aiptref($caseId), 'case_id' => $caseId,
            'create_new_client' => '1', 'new_client_name' => $clientName, 'new_client_logo' => $this->logo(),
            'has_opponent_trademark' => '1', 'opponent_trademark_option' => 'new', 'new_opponent_name' => $opponentName,
            'new_opponent_logo' => $this->logo(),
        ])->assertOk()->assertJson(['success' => true]);

        $tm = DB::table('trade_mark_tickets')->where('aiptref', $tmRef)->first();
        $client = DB::table('clients')->where('client_name', $clientName)->first();
        $opponent = DB::table('li_opponent_trademarks')->where('opponent_name', $opponentName)->first();
        $this->files[] = public_path('TradeMarksLogo/' . $tm->img_paths);
        $this->files[] = getcwd() . '/public/clientimages/' . $client->img_path;
        $this->files[] = getcwd() . '/public/OpponentImages/' . $opponent->logo_path;

        $this->assertSame((int) $client->id, (int) $tm->client_id);
        $this->assertFileExists(getcwd() . '/public/clientimages/' . $client->img_path);
        $this->assertSame((int) $caseId, (int) $opponent->case_id);
        $this->assertSame((int) $tm->id, (int) $opponent->related_trademark_id);
        $this->assertNull($opponent->updated_at);
    }

    // ---- both flows share one implementation ----

    public function test_store_uses_the_service(): void
    {
        $aiptref = 'LI-' . uniqid();
        $this->mock(LitigationTrademarkService::class)->shouldReceive('storeForCase')->once()
            ->andReturn(['trademark_id' => null, 'li_client_id' => null, 'opponent_trademark_id' => null]);

        $this->post('/litigation/cases/store', $this->storeTrademarkFields($aiptref))
            ->assertRedirect(route('litigation.cases.index'));

        $this->assertDatabaseHas('li_cases', ['aiptref' => $aiptref]);
    }

    public function test_create_trademark_uses_the_service(): void
    {
        $this->mock(LitigationTrademarkService::class)->shouldReceive('createTrademark')->once()
            ->andReturn(['success' => true, 'trademark_id' => 5, 'case_id' => null]);

        $this->withHeaders(self::AJAX)->post('/litigation/cases/create-trademark', [
            'trademark_aiptref' => 'TM-' . uniqid(), 'trademark_name' => 'Mark', 'trademark_logo' => $this->logo(),
            'case_aiptref' => 'X',
        ])->assertOk()->assertJson(['success' => true, 'trademark_id' => 5, 'case_id' => null]);
    }

    public function test_the_old_copies_are_gone_from_the_controller(): void
    {
        foreach (['storeTrademarkFromRequest', 'createTrademarkFromRequest', 'litigationTrademarkApprovalFields'] as $method) {
            $this->assertFalse(method_exists(CasesController::class, $method), "CasesController::$method should be deleted");
        }
    }

    // ---- what moving the code must not change ----

    public function test_store_with_an_unknown_client_rolls_back_the_case(): void
    {
        $aiptref = 'LI-' . uniqid();
        $tmRef = 'TM-' . uniqid();

        $response = $this->from('/litigation/cases/add')->post('/litigation/cases/store', [
            'aiptref' => $aiptref, 'type' => 2,
            'is_outside_trademark_case' => '1', 'has_trademark_data' => '1',
            'trademark_aiptref' => $tmRef, 'trademark_name' => 'Mark', 'trademark_logo' => $this->logo(),
            'trademark_existing_client_id' => (int) DB::table('li_clients')->max('id') + 1000,
        ]);

        $response->assertRedirect('/litigation/cases/add');
        $this->assertStringStartsWith('The case was not saved because the trademark could not be created.', session('error'));
        $this->assertDatabaseMissing('li_cases', ['aiptref' => $aiptref]);
        $this->assertDatabaseMissing('trade_mark_tickets', ['aiptref' => $tmRef]);
    }

    public function test_store_does_not_read_a_client_logo(): void
    {
        $aiptref = 'LI-' . uniqid();
        $clientName = 'Client ' . uniqid();

        $this->post('/litigation/cases/store', $this->storeTrademarkFields($aiptref, [
            'trademark_create_new_client' => '1', 'trademark_new_client_name' => $clientName,
            'trademark_new_client_logo' => $this->logo(),
        ]))->assertRedirect(route('litigation.cases.index'));

        $case = DB::table('li_cases')->where('aiptref', $aiptref)->first();
        $tmId = DB::table('li_cases_ids')->where('case_id', $case->id)->where('type', 2)->value('id_tkt');
        $this->files[] = public_path('TradeMarksLogo/' . DB::table('trade_mark_tickets')->where('id', $tmId)->value('img_paths'));

        $this->assertNull(DB::table('clients')->where('client_name', $clientName)->value('img_path'));
    }

    public function test_create_trademark_checks_the_permission_before_validating(): void
    {
        $this->actingAs($this->makeUser())
            ->withHeaders(self::AJAX)
            ->post('/litigation/cases/create-trademark', [])
            ->assertForbidden();
    }

    private function storeTrademarkFields(string $aiptref, array $extra = []): array
    {
        return array_merge([
            'aiptref' => $aiptref, 'type' => 2,
            'is_outside_trademark_case' => '1', 'has_trademark_data' => '1',
            'trademark_aiptref' => 'TM-' . uniqid(), 'trademark_name' => 'Mark', 'trademark_logo' => $this->logo(),
            'trademark_existing_client_id' => $this->makeLiClient()->id,
        ], $extra);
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

    private function makeCase(): int
    {
        return (int) DB::table('li_cases')->insertGetId([
            'aiptref' => 'LI-' . uniqid(), 'title' => 'Case ' . uniqid(), 'department' => 2, 'status' => 'Open',
            'added_by' => $this->user->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function aiptref(int $caseId): string
    {
        return DB::table('li_cases')->where('id', $caseId)->value('aiptref');
    }

    private function makeLiClient(): object
    {
        $id = DB::table('li_clients')->insertGetId(['client_name' => 'Li Client ' . uniqid(), 'created_at' => now()]);

        return DB::table('li_clients')->where('id', $id)->first();
    }

    private function makeOpponent(): int
    {
        return (int) DB::table('li_opponent_trademarks')->insertGetId([
            'opponent_name' => 'Opponent ' . uniqid(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** an li_countries row whose name matches a countries row (null when the local data has none) */
    private function countryPair(): ?object
    {
        return DB::table('li_countries')
            ->join('countries', 'countries.country_name', '=', 'li_countries.name')
            ->whereNull('countries.deleted_at')
            ->select('li_countries.id as li_id', 'countries.id')
            ->first();
    }

    private function logo(): UploadedFile
    {
        return UploadedFile::fake()->image('logo.png');
    }
}
