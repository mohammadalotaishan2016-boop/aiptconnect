<?php

namespace Modules\Litigation\Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Litigation\Entities\LiOpponentTrademark;
use Modules\Litigation\Entities\LiOpponentTrademarkHistory;
use Modules\Litigation\Entities\LiCases;
use Modules\Litigation\Entities\LiClient;
use Modules\Litigation\Entities\LiCountry;
use Modules\Litigation\Entities\LiMethode;
use Modules\Litigation\Entities\LiProcedure;
use Modules\Litigation\Entities\LiAssociate;
use App\Models\User;
use App\Models\TradeMarkTicket;

class LiOpponentTrademarkModelTest extends TestCase
{
    use RefreshDatabase;

    protected $trademark;
    protected $case;
    protected $client;
    protected $country;
    protected $methode;
    protected $procedure;
    protected $associate;
    protected $user;
    protected $relatedTrademark;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->client = LiClient::create(['client_name' => 'Test Client']);
        $this->country = LiCountry::create(['name' => 'Test Country']);
        $this->methode = LiMethode::create(['_methode_name' => 'Test Status', 'color' => '#667eea']);
        $this->procedure = LiProcedure::create(['procedure_name' => 'Test Procedure']);
        $this->associate = LiAssociate::create(['associate_name' => 'Test Associate']);
        $this->case = LiCases::create([
            'title' => 'Test Case',
            'aiptref' => 'TEST-001',
            'attorney_id' => $this->user->id,
        ]);

        $this->trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test Opponent',
            'reference' => 'REF-001',
            'case_id' => $this->case->id,
            'client_id' => $this->client->id,
            'country_id' => $this->country->id,
            'methode_id' => $this->methode->id,
            'procedure_id' => $this->procedure->id,
            'associate_id' => $this->associate->id,
            'assigned_to' => $this->user->id,
        ]);
    }

    /** @test */
    public function opponent_trademark_has_fillable_attributes()
    {
        $fillable = [
            'reference',
            'opponent_name',
            'opponent_representative',
            'case_id',
            'client_id',
            'associate_id',
            'methode_id',
            'procedure_id',
            'country_id',
            'assigned_to',
            'class',
            'filing_no',
            'filing_date',
            'next_hearing_date',
            'renewal_date',
            'status_note',
            'logo_path',
            'folder_path',
            'document_link',
            'related_trademark_id',
            'description',
            'client_comments',
            'meta',
        ];

        $model = new LiOpponentTrademark();
        $this->assertEquals($fillable, $model->getFillable());
    }

    /** @test */
    public function opponent_trademark_uses_soft_deletes()
    {
        $this->assertTrue(method_exists($this->trademark, 'getDeletedAtColumn'));
        $this->assertTrue(in_array('Illuminate\Database\Eloquent\SoftDeletes', class_uses_recursive($this->trademark)));
    }

    /** @test */
    public function opponent_trademark_casts_dates_correctly()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
            'filing_date' => '2024-01-15',
            'next_hearing_date' => '2024-06-15',
            'renewal_date' => '2025-01-15',
        ]);

        $this->assertInstanceOf(\Carbon\Carbon::class, $trademark->filing_date);
        $this->assertInstanceOf(\Carbon\Carbon::class, $trademark->next_hearing_date);
        $this->assertInstanceOf(\Carbon\Carbon::class, $trademark->renewal_date);
    }

    /** @test */
    public function opponent_trademark_casts_meta_as_array()
    {
        $meta = ['key1' => 'value1', 'key2' => 'value2'];
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
            'meta' => $meta,
        ]);

        $this->assertIsArray($trademark->meta);
        $this->assertEquals($meta, $trademark->meta);
    }

    /** @test */
    public function opponent_trademark_belongs_to_case()
    {
        $this->assertInstanceOf(LiCases::class, $this->trademark->case);
        $this->assertEquals($this->case->id, $this->trademark->case->id);
    }

    /** @test */
    public function opponent_trademark_belongs_to_client()
    {
        $this->assertInstanceOf(LiClient::class, $this->trademark->client);
        $this->assertEquals($this->client->id, $this->trademark->client->id);
    }

    /** @test */
    public function opponent_trademark_belongs_to_country()
    {
        $this->assertInstanceOf(LiCountry::class, $this->trademark->country);
        $this->assertEquals($this->country->id, $this->trademark->country->id);
    }

    /** @test */
    public function opponent_trademark_belongs_to_methode()
    {
        $this->assertInstanceOf(LiMethode::class, $this->trademark->methode);
        $this->assertEquals($this->methode->id, $this->trademark->methode->id);
    }

    /** @test */
    public function opponent_trademark_belongs_to_procedure()
    {
        $this->assertInstanceOf(LiProcedure::class, $this->trademark->procedure);
        $this->assertEquals($this->procedure->id, $this->trademark->procedure->id);
    }

    /** @test */
    public function opponent_trademark_belongs_to_associate()
    {
        $this->assertInstanceOf(LiAssociate::class, $this->trademark->associate);
        $this->assertEquals($this->associate->id, $this->trademark->associate->id);
    }

    /** @test */
    public function opponent_trademark_belongs_to_assignee()
    {
        $this->assertInstanceOf(User::class, $this->trademark->assignee);
        $this->assertEquals($this->user->id, $this->trademark->assignee->id);
    }

    /** @test */
    public function opponent_trademark_has_many_histories()
    {
        $history1 = LiOpponentTrademarkHistory::create([
            'opponent_trademark_id' => $this->trademark->id,
            'comment' => 'History 1',
            'added_by' => $this->user->id,
        ]);

        $history2 = LiOpponentTrademarkHistory::create([
            'opponent_trademark_id' => $this->trademark->id,
            'comment' => 'History 2',
            'added_by' => $this->user->id,
        ]);

        $this->assertCount(2, $this->trademark->histories);
        $this->assertInstanceOf(LiOpponentTrademarkHistory::class, $this->trademark->histories->first());
    }

    /** @test */
    public function opponent_trademark_relationships_handle_null_values()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'No Relations',
            'case_id' => null,
            'client_id' => null,
            'country_id' => null,
        ]);

        $this->assertNull($trademark->case);
        $this->assertNull($trademark->client);
        $this->assertNull($trademark->country);
    }

    /** @test */
    public function opponent_trademark_can_be_soft_deleted()
    {
        $this->trademark->delete();
        $this->assertSoftDeleted('li_opponent_trademarks', ['id' => $this->trademark->id]);
    }

    /** @test */
    public function soft_deleted_trademark_can_be_restored()
    {
        $this->trademark->delete();
        $this->assertSoftDeleted('li_opponent_trademarks', ['id' => $this->trademark->id]);

        $this->trademark->restore();
        $this->assertDatabaseHas('li_opponent_trademarks', [
            'id' => $this->trademark->id,
            'deleted_at' => null,
        ]);
    }

    /** @test */
    public function opponent_trademark_can_be_permanently_deleted()
    {
        $id = $this->trademark->id;
        $this->trademark->forceDelete();
        $this->assertDatabaseMissing('li_opponent_trademarks', ['id' => $id]);
    }

    /** @test */
    public function opponent_trademark_table_name_is_correct()
    {
        $model = new LiOpponentTrademark();
        $this->assertEquals('li_opponent_trademarks', $model->getTable());
    }

    /** @test */
    public function opponent_trademark_timestamps_are_enabled()
    {
        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
        ]);

        $this->assertNotNull($trademark->created_at);
        $this->assertNotNull($trademark->updated_at);
    }

    /** @test */
    public function opponent_trademark_meta_can_store_json()
    {
        $complexMeta = [
            'notes' => ['note1', 'note2'],
            'tags' => ['tag1', 'tag2'],
            'custom' => [
                'field1' => 'value1',
                'field2' => 123,
            ],
        ];

        $trademark = LiOpponentTrademark::create([
            'opponent_name' => 'Test',
            'meta' => $complexMeta,
        ]);

        $this->assertEquals($complexMeta, $trademark->meta);
        $this->assertEquals('value1', $trademark->meta['custom']['field1']);
    }

    /** @test */
    public function opponent_trademark_relationships_are_eager_loadable()
    {
        $trademark = LiOpponentTrademark::with([
            'case',
            'client',
            'country',
            'methode',
            'procedure',
            'associate',
            'assignee',
            'histories'
        ])->find($this->trademark->id);

        $this->assertTrue($trademark->relationLoaded('case'));
        $this->assertTrue($trademark->relationLoaded('client'));
        $this->assertTrue($trademark->relationLoaded('country'));
    }
}

