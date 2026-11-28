<?php

namespace Modules\Litigation\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use App\Models\User;
use Modules\Litigation\Entities\LiOpponentTrademark;
use Modules\Litigation\Entities\LiOpponentTrademarkHistory;
use Modules\Litigation\Entities\LiCases;
use Modules\Litigation\Entities\LiClient;
use Modules\Litigation\Entities\LiCountry;
use Modules\Litigation\Entities\LiMethode;
use Modules\Litigation\Entities\LiProcedure;
use Modules\Litigation\Entities\LiAssociate;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class OpponentTrademarkTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $superAdminRole;
    protected $case;
    protected $client;
    protected $country;
    protected $methode;
    protected $procedure;
    protected $associate;

    private string $sandbox;

    private string $originalCwd;

    protected function setUp(): void
    {
        parent::setUp();

        // Never touch the real public/OpponentImages: the controller writes to the relative path
        // public/OpponentImages and tearDown() empties public_path('OpponentImages').
        $this->sandbox = sys_get_temp_dir() . '/opponent-trademark-tests-' . uniqid();
        File::ensureDirectoryExists($this->sandbox . '/public');
        $this->app->instance('path.public', $this->sandbox . '/public');
        $this->originalCwd = getcwd();
        chdir($this->sandbox);
        
        // Create test user
        $this->user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        // Create SuperAdmin role and assign permissions
        $this->superAdminRole = Role::firstOrCreate(['name' => 'SuperAdmin']);
        $permissions = [
            'litigation-opponent-trademarks-list',
            'litigation-opponent-trademarks-view',
            'litigation-opponent-trademarks-create',
            'litigation-opponent-trademarks-edit',
            'litigation-opponent-trademarks-delete',
        ];
        
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
            $this->superAdminRole->givePermissionTo($permission);
        }
        
        $this->user->assignRole($this->superAdminRole);

        // Create related entities
        $this->client = LiClient::create([
            'client_name' => 'Test Client',
        ]);

        $this->country = LiCountry::create([
            'name' => 'Test Country',
        ]);

        $this->methode = LiMethode::create([
            '_methode_name' => 'Test Status',
            'color' => '#667eea',
        ]);

        $this->procedure = LiProcedure::create([
            'procedure_name' => 'Test Procedure',
        ]);

        $this->associate = LiAssociate::create([
            'associate_name' => 'Test Associate',
        ]);

        $this->case = LiCases::create([
            'title' => 'Test Case',
            'aiptref' => 'TEST-001',
            'attorney_id' => $this->user->id,
            'client_id' => $this->client->id,
            'country_id' => $this->country->id,
        ]);

        Storage::fake('public');
        File::ensureDirectoryExists(public_path('OpponentImages'));
    }

    protected function tearDown(): void
    {
        chdir($this->originalCwd);
        File::deleteDirectory($this->sandbox);
        parent::tearDown();
    }

    // ==================== INDEX TESTS ====================

    /** @test */
    public function user_can_view_opponent_trademarks_index_page()
    {
        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.index'));

        $response->assertStatus(200);
        $response->assertViewIs('litigation::opponent-trademarks.index');
    }

    /** @test */
    public function unauthenticated_user_cannot_view_opponent_trademarks_index()
    {
        $response = $this->get(route('litigation.opponent-trademarks.index'));
        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function user_without_permission_cannot_view_opponent_trademarks_index()
    {
        $userWithoutPermission = User::factory()->create();
        $response = $this->actingAs($userWithoutPermission)
            ->get(route('litigation.opponent-trademarks.index'));
        $response->assertStatus(403);
    }

    /** @test */
    public function index_page_shows_opponent_trademarks_list()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test Opponent',
            'case_id' => $this->case->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.index'));

        $response->assertSee('Test Opponent');
    }

    /** @test */
    public function index_page_supports_search_filtering()
    {
        LiOpponentTrademark::create(['opponent_name' => 'Apple Inc']);
        LiOpponentTrademark::create(['opponent_name' => 'Microsoft Corp']);

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.index', ['search' => 'Apple']));

        $response->assertSee('Apple Inc');
        $response->assertDontSee('Microsoft Corp');
    }

    /** @test */
    public function index_page_supports_case_filtering()
    {
        $case2 = LiCases::create([
            'title' => 'Case 2',
            'aiptref' => 'TEST-002',
            'attorney_id' => $this->user->id,
        ]);

        $trademark1 = LiOpponentTrademark::create([
            'opponent_name' => 'Opponent 1',
            'case_id' => $this->case->id,
        ]);

        $trademark2 = LiOpponentTrademark::create([
            'opponent_name' => 'Opponent 2',
            'case_id' => $case2->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.index', ['case_id' => $this->case->id]));

        $response->assertSee('Opponent 1');
        $response->assertDontSee('Opponent 2');
    }

    // ==================== CREATE TESTS ====================

    /** @test */
    public function user_can_view_create_opponent_trademark_page()
    {
        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.create'));

        $response->assertStatus(200);
        $response->assertViewIs('litigation::opponent-trademarks.create');
    }

    /** @test */
    public function user_can_create_opponent_trademark_with_required_fields()
    {
        $data = [
            'opponent_name' => 'Test Opponent Name',
        ];

        $response = $this->actingAs($this->user)
            ->post(route('litigation.opponent-trademarks.store'), $data);

        $response->assertRedirect(route('litigation.opponent-trademarks.index'));
        $this->assertDatabaseHas('li_opponent_trademarks', [
            'opponent_name' => 'Test Opponent Name',
        ]);
    }

    /** @test */
    public function user_can_create_opponent_trademark_with_all_fields()
    {
        $data = [
            'opponent_name' => 'Complete Opponent',
            'reference' => 'REF-001',
            'opponent_representative' => 'John Doe',
            'case_id' => $this->case->id,
            'client_id' => $this->client->id,
            'associate_id' => $this->associate->id,
            'methode_id' => $this->methode->id,
            'procedure_id' => $this->procedure->id,
            'country_id' => $this->country->id,
            'assigned_to' => $this->user->id,
            'class' => 'Class 25',
            'filing_no' => 'FIL-12345',
            'filing_date' => '2024-01-15',
            'next_hearing_date' => '2024-06-15',
            'renewal_date' => '2025-01-15',
            'status_note' => 'Active',
            'description' => 'Test description',
            'client_comments' => 'Client notes',
        ];

        $response = $this->actingAs($this->user)
            ->post(route('litigation.opponent-trademarks.store'), $data);

        $response->assertRedirect(route('litigation.opponent-trademarks.index'));
        $this->assertDatabaseHas('li_opponent_trademarks', [
            'opponent_name' => 'Complete Opponent',
            'reference' => 'REF-001',
        ]);
    }

    /** @test */
    public function opponent_name_is_required()
    {
        $response = $this->actingAs($this->user)
            ->post(route('litigation.opponent-trademarks.store'), []);

        $response->assertSessionHasErrors('opponent_name');
    }

    /** @test */
    public function user_can_upload_logo_when_creating()
    {
        $logo = UploadedFile::fake()->image('logo.jpg', 200, 200);

        $data = [
            'opponent_name' => 'Test with Logo',
            'logo' => $logo,
        ];

        $response = $this->actingAs($this->user)
            ->post(route('litigation.opponent-trademarks.store'), $data);

        $response->assertRedirect();
        $trademark = LiOpponentTrademark::where('opponent_name', 'Test with Logo')->first();
        $this->assertNotNull($trademark->logo_path);
        $this->assertFileExists(public_path('OpponentImages/' . $trademark->logo_path));
    }

    /** @test */
    public function user_can_upload_document_when_creating()
    {
        $document = UploadedFile::fake()->create('document.pdf', 100);

        $data = [
            'opponent_name' => 'Test with Document',
            'document' => $document,
        ];

        $response = $this->actingAs($this->user)
            ->post(route('litigation.opponent-trademarks.store'), $data);

        $response->assertRedirect();
        $trademark = LiOpponentTrademark::where('opponent_name', 'Test with Document')->first();
        $this->assertNotNull($trademark->document_link);
        Storage::disk('public')->assertExists($trademark->document_link);
    }

    /** @test */
    public function logo_must_be_valid_image()
    {
        $invalidFile = UploadedFile::fake()->create('document.pdf', 100);

        $data = [
            'opponent_name' => 'Test',
            'logo' => $invalidFile,
        ];

        $response = $this->actingAs($this->user)
            ->post(route('litigation.opponent-trademarks.store'), $data);

        $response->assertSessionHasErrors('logo');
    }

    /** @test */
    public function logo_size_must_be_within_limit()
    {
        $largeLogo = UploadedFile::fake()->image('large.jpg')->size(3000); // 3MB

        $data = [
            'opponent_name' => 'Test',
            'logo' => $largeLogo,
        ];

        $response = $this->actingAs($this->user)
            ->post(route('litigation.opponent-trademarks.store'), $data);

        $response->assertSessionHasErrors('logo');
    }

    // ==================== SHOW TESTS ====================

    /** @test */
    public function user_can_view_opponent_trademark_details()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test Opponent',
            'case_id' => $this->case->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.show', $trademark->id));

        $response->assertStatus(200);
        $response->assertViewIs('litigation::opponent-trademarks.show');
        $response->assertSee('Test Opponent');
    }

    /** @test */
    public function user_cannot_view_nonexistent_opponent_trademark()
    {
        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.show', 99999));

        $response->assertStatus(404);
    }

    // ==================== EDIT TESTS ====================

    /** @test */
    public function user_can_view_edit_opponent_trademark_page()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test Opponent',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.edit', $trademark->id));

        $response->assertStatus(200);
        $response->assertViewIs('litigation::opponent-trademarks.edit');
        $response->assertSee('Test Opponent');
    }

    /** @test */
    public function user_can_update_opponent_trademark()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Original Name',
        ]);

        $data = [
            'opponent_name' => 'Updated Name',
            'reference' => 'UPD-001',
        ];

        $response = $this->actingAs($this->user)
            ->put(route('litigation.opponent-trademarks.update', $trademark->id), $data);

        $response->assertRedirect(route('litigation.opponent-trademarks.index'));
        $this->assertDatabaseHas('li_opponent_trademarks', [
            'id' => $trademark->id,
            'opponent_name' => 'Updated Name',
            'reference' => 'UPD-001',
        ]);
    }

    /** @test */
    public function user_can_replace_logo_when_updating()
    {
        $oldLogo = UploadedFile::fake()->image('old.jpg');
        $oldLogoPath = $oldLogo->store('test', 'public');
        
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
            'logo_path' => basename($oldLogoPath),
        ]);

        $newLogo = UploadedFile::fake()->image('new.jpg');

        $data = [
            'opponent_name' => 'Test',
            'logo' => $newLogo,
        ];

        $response = $this->actingAs($this->user)
            ->put(route('litigation.opponent-trademarks.update', $trademark->id), $data);

        $response->assertRedirect();
        $trademark->refresh();
        $this->assertNotEquals(basename($oldLogoPath), $trademark->logo_path);
    }

    /** @test */
    public function user_can_replace_document_when_updating()
    {
        $oldDoc = UploadedFile::fake()->create('old.pdf');
        $oldDocPath = $oldDoc->store('opponent-trademarks/documents', 'public');
        
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
            'document_link' => $oldDocPath,
        ]);

        $newDoc = UploadedFile::fake()->create('new.pdf');

        $data = [
            'opponent_name' => 'Test',
            'document' => $newDoc,
        ];

        $response = $this->actingAs($this->user)
            ->put(route('litigation.opponent-trademarks.update', $trademark->id), $data);

        $response->assertRedirect();
        Storage::disk('public')->assertMissing($oldDocPath);
    }

    // ==================== DELETE TESTS ====================

    /** @test */
    public function user_can_soft_delete_opponent_trademark()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'To Delete',
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('litigation.opponent-trademarks.delete', $trademark->id));

        $response->assertRedirect(route('litigation.opponent-trademarks.index'));
        $this->assertSoftDeleted('li_opponent_trademarks', [
            'id' => $trademark->id,
        ]);
    }

    /** @test */
    public function soft_deleted_trademark_does_not_appear_in_index()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Deleted One',
        ]);
        $trademark->delete();

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.index'));

        $response->assertDontSee('Deleted One');
    }

    /** @test */
    public function user_can_view_trashed_opponent_trademarks()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Trashed',
        ]);
        $trademark->delete();

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.trashed'));

        $response->assertStatus(200);
        $response->assertSee('Trashed');
    }

    /** @test */
    public function user_can_restore_soft_deleted_opponent_trademark()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'To Restore',
        ]);
        $trademark->delete();

        $response = $this->actingAs($this->user)
            ->post(route('litigation.opponent-trademarks.restore', $trademark->id));

        $response->assertRedirect();
        $this->assertDatabaseHas('li_opponent_trademarks', [
            'id' => $trademark->id,
            'deleted_at' => null,
        ]);
    }

    /** @test */
    public function user_can_permanently_delete_opponent_trademark()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'To Force Delete',
        ]);
        $trademark->delete();

        $response = $this->actingAs($this->user)
            ->delete(route('litigation.opponent-trademarks.force-delete', $trademark->id));

        $response->assertRedirect();
        $this->assertDatabaseMissing('li_opponent_trademarks', [
            'id' => $trademark->id,
        ]);
    }

    /** @test */
    public function logo_is_deleted_when_trademark_is_permanently_deleted()
    {
        $logo = UploadedFile::fake()->image('logo.jpg');
        $logoPath = 'test-logo-' . time() . '.jpg';
        File::put(public_path('OpponentImages/' . $logoPath), $logo->getContent());

        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
            'logo_path' => $logoPath,
        ]);
        $trademark->delete();

        $this->actingAs($this->user)
            ->delete(route('litigation.opponent-trademarks.force-delete', $trademark->id));

        $this->assertFileDoesNotExist(public_path('OpponentImages/' . $logoPath));
    }

    // ==================== HISTORY TESTS ====================

    /** @test */
    public function user_can_add_history_entry()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
        ]);

        $data = [
            'type' => 'Hearing',
            'status' => 'Completed',
            'comment' => 'Test comment',
        ];

        $response = $this->actingAs($this->user)
            ->post(route('litigation.opponent-trademarks.histories.store', $trademark->id), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('li_opponent_trademark_histories', [
            'opponent_trademark_id' => $trademark->id,
            'type' => 'Hearing',
            'status' => 'Completed',
            'comment' => 'Test comment',
            'added_by' => $this->user->id,
        ]);
    }

    /** @test */
    public function user_can_upload_attachment_with_history_entry()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
        ]);

        $attachment = UploadedFile::fake()->create('attachment.pdf', 100);

        $data = [
            'type' => 'Document',
            'comment' => 'With attachment',
            'attachment' => $attachment,
        ];

        $response = $this->actingAs($this->user)
            ->post(route('litigation.opponent-trademarks.histories.store', $trademark->id), $data);

        $response->assertRedirect();
        $history = LiOpponentTrademarkHistory::where('opponent_trademark_id', $trademark->id)->first();
        $this->assertNotNull($history->file_path);
        Storage::disk('public')->assertExists($history->file_path);
    }

    /** @test */
    public function history_entries_are_displayed_in_edit_page()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
        ]);

        LiOpponentTrademarkHistory::create([
            'opponent_trademark_id' => $trademark->id,
            'type' => 'Hearing',
            'comment' => 'Test history',
            'added_by' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.edit', $trademark->id));

        $response->assertSee('Test history');
    }

    // ==================== RELATIONSHIPS TESTS ====================

    /** @test */
    public function opponent_trademark_belongs_to_case()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
            'case_id' => $this->case->id,
        ]);

        $this->assertEquals($this->case->id, $trademark->case->id);
        $this->assertEquals('Test Case', $trademark->case->title);
    }

    /** @test */
    public function opponent_trademark_belongs_to_client()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
            'client_id' => $this->client->id,
        ]);

        $this->assertEquals($this->client->id, $trademark->client->id);
    }

    /** @test */
    public function opponent_trademark_belongs_to_country()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
            'country_id' => $this->country->id,
        ]);

        $this->assertEquals($this->country->id, $trademark->country->id);
    }

    /** @test */
    public function opponent_trademark_has_many_histories()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
        ]);

        $history1 = LiOpponentTrademarkHistory::create([
            'opponent_trademark_id' => $trademark->id,
            'comment' => 'History 1',
            'added_by' => $this->user->id,
        ]);

        $history2 = LiOpponentTrademarkHistory::create([
            'opponent_trademark_id' => $trademark->id,
            'comment' => 'History 2',
            'added_by' => $this->user->id,
        ]);

        $this->assertCount(2, $trademark->histories);
    }

    // ==================== REPORTS TESTS ====================

    /** @test */
    public function user_can_access_report_select_page()
    {
        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.report.select'));

        $response->assertStatus(200);
        $response->assertViewIs('litigation::opponent-trademarks.report-select');
    }

    /** @test */
    public function report_result_filters_by_country()
    {
        $country2 = LiCountry::create(['name' => 'Country 2']);
        
        $trademark1 = LiOpponentTrademark::create([
            'opponent_name' => 'Opponent 1',
            'country_id' => $this->country->id,
        ]);

        $trademark2 = LiOpponentTrademark::create([
            'opponent_name' => 'Opponent 2',
            'country_id' => $country2->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.report.result', [
                'countries' => $this->country->id
            ]));

        $response->assertSee('Opponent 1');
        $response->assertDontSee('Opponent 2');
    }

    /** @test */
    public function report_result_filters_by_client()
    {
        $client2 = LiClient::create(['client_name' => 'Client 2']);
        
        $trademark1 = LiOpponentTrademark::create([
            'opponent_name' => 'Opponent 1',
            'client_id' => $this->client->id,
        ]);

        $trademark2 = LiOpponentTrademark::create([
            'opponent_name' => 'Opponent 2',
            'client_id' => $client2->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.report.result', [
                'clients' => $this->client->id
            ]));

        $response->assertSee('Opponent 1');
        $response->assertDontSee('Opponent 2');
    }

    /** @test */
    public function report_result_filters_by_case()
    {
        $case2 = LiCases::create([
            'title' => 'Case 2',
            'aiptref' => 'TEST-002',
            'attorney_id' => $this->user->id,
        ]);
        
        $trademark1 = LiOpponentTrademark::create([
            'opponent_name' => 'Opponent 1',
            'case_id' => $this->case->id,
        ]);

        $trademark2 = LiOpponentTrademark::create([
            'opponent_name' => 'Opponent 2',
            'case_id' => $case2->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.report.result', [
                'cases' => $this->case->id
            ]));

        $response->assertSee('Opponent 1');
        $response->assertDontSee('Opponent 2');
    }

    /** @test */
    public function report_result_filters_by_filing_date_range()
    {
        $trademark1 = LiOpponentTrademark::create([
            'opponent_name' => 'Opponent 1',
            'filing_date' => '2024-01-15',
        ]);

        $trademark2 = LiOpponentTrademark::create([
            'opponent_name' => 'Opponent 2',
            'filing_date' => '2024-06-15',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.report.result', [
                'starts_at' => '2024-01-01',
                'ends_at' => '2024-03-31'
            ]));

        $response->assertSee('Opponent 1');
        $response->assertDontSee('Opponent 2');
    }

    /** @test */
    public function report_result_searches_by_opponent_name()
    {
        LiOpponentTrademark::create(['opponent_name' => 'Apple Inc']);
        LiOpponentTrademark::create(['opponent_name' => 'Microsoft Corp']);

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.report.result', [
                'search' => 'Apple',
                'type' => '1'
            ]));

        $response->assertSee('Apple Inc');
        $response->assertDontSee('Microsoft Corp');
    }

    /** @test */
    public function report_result_searches_by_reference()
    {
        LiOpponentTrademark::create([
            'opponent_name' => 'Opponent 1',
            'reference' => 'REF-001',
        ]);
        LiOpponentTrademark::create([
            'opponent_name' => 'Opponent 2',
            'reference' => 'REF-002',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.report.result', [
                'search' => 'REF-001',
                'type' => '2'
            ]));

        $response->assertSee('Opponent 1');
        $response->assertDontSee('Opponent 2');
    }

    /** @test */
    public function report_result_searches_by_filing_number()
    {
        LiOpponentTrademark::create([
            'opponent_name' => 'Opponent 1',
            'filing_no' => 'FIL-12345',
        ]);
        LiOpponentTrademark::create([
            'opponent_name' => 'Opponent 2',
            'filing_no' => 'FIL-67890',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.report.result', [
                'search' => '12345',
                'type' => '3'
            ]));

        $response->assertSee('Opponent 1');
        $response->assertDontSee('Opponent 2');
    }

    /** @test */
    public function report_result_paginates_results()
    {
        // Create more than 15 records (default pagination)
        for ($i = 1; $i <= 20; $i++) {
            LiOpponentTrademark::create([
                'opponent_name' => "Opponent {$i}",
            ]);
        }

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.report.result'));

        $response->assertStatus(200);
        // Should show pagination links
        $response->assertSee('pagination');
    }

    // ==================== VALIDATION TESTS ====================

    /** @test */
    public function case_id_must_exist_if_provided()
    {
        $data = [
            'opponent_name' => 'Test',
            'case_id' => 99999,
        ];

        $response = $this->actingAs($this->user)
            ->post(route('litigation.opponent-trademarks.store'), $data);

        $response->assertSessionHasErrors('case_id');
    }

    /** @test */
    public function client_id_must_exist_if_provided()
    {
        $data = [
            'opponent_name' => 'Test',
            'client_id' => 99999,
        ];

        $response = $this->actingAs($this->user)
            ->post(route('litigation.opponent-trademarks.store'), $data);

        $response->assertSessionHasErrors('client_id');
    }

    /** @test */
    public function country_id_must_exist_if_provided()
    {
        $data = [
            'opponent_name' => 'Test',
            'country_id' => 99999,
        ];

        $response = $this->actingAs($this->user)
            ->post(route('litigation.opponent-trademarks.store'), $data);

        $response->assertSessionHasErrors('country_id');
    }

    /** @test */
    public function filing_date_must_be_valid_date()
    {
        $data = [
            'opponent_name' => 'Test',
            'filing_date' => 'invalid-date',
        ];

        $response = $this->actingAs($this->user)
            ->post(route('litigation.opponent-trademarks.store'), $data);

        $response->assertSessionHasErrors('filing_date');
    }

    /** @test */
    public function document_size_must_be_within_limit()
    {
        $largeDocument = UploadedFile::fake()->create('large.pdf', 6000); // 6MB

        $data = [
            'opponent_name' => 'Test',
            'document' => $largeDocument,
        ];

        $response = $this->actingAs($this->user)
            ->post(route('litigation.opponent-trademarks.store'), $data);

        $response->assertSessionHasErrors('document');
    }

    // ==================== EDGE CASES ====================

    /** @test */
    public function opponent_trademark_without_case_still_works()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'No Case',
            'case_id' => null,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.show', $trademark->id));

        $response->assertStatus(200);
        $this->assertNull($trademark->case);
    }

    /** @test */
    public function opponent_trademark_without_logo_still_displays()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'No Logo',
            'logo_path' => null,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.show', $trademark->id));

        $response->assertStatus(200);
        $response->assertSee('N/A');
    }

    /** @test */
    public function opponent_trademark_without_document_still_displays()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'No Document',
            'document_link' => null,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('litigation.opponent-trademarks.show', $trademark->id));

        $response->assertStatus(200);
        $response->assertSee('N/A');
    }

    /** @test */
    public function history_entry_without_attachment_still_works()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
        ]);

        $data = [
            'type' => 'Note',
            'comment' => 'No attachment',
        ];

        $response = $this->actingAs($this->user)
            ->post(route('litigation.opponent-trademarks.histories.store', $trademark->id), $data);

        $response->assertRedirect();
        $history = LiOpponentTrademarkHistory::where('opponent_trademark_id', $trademark->id)->first();
        $this->assertNull($history->file_path);
    }

    /** @test */
    public function updating_trademark_without_changing_logo_preserves_existing_logo()
    {
        $logoPath = 'existing-logo.jpg';
        File::put(public_path('OpponentImages/' . $logoPath), 'fake content');

        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
            'logo_path' => $logoPath,
        ]);

        $data = [
            'opponent_name' => 'Updated Name',
        ];

        $response = $this->actingAs($this->user)
            ->put(route('litigation.opponent-trademarks.update', $trademark->id), $data);

        $response->assertRedirect();
        $trademark->refresh();
        $this->assertEquals($logoPath, $trademark->logo_path);
    }

    /** @test */
    public function soft_deleted_trademark_histories_are_also_soft_deleted()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
        ]);

        $history = LiOpponentTrademarkHistory::create([
            'opponent_trademark_id' => $trademark->id,
            'comment' => 'Test history',
            'added_by' => $this->user->id,
        ]);

        $trademark->delete();

        $this->assertSoftDeleted('li_opponent_trademark_histories', [
            'id' => $history->id,
        ]);
    }
}

