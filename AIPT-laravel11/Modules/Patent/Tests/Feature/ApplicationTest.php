<?php

namespace Modules\Patent\Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Mockery\MockInterface;
use Modules\Patent\Services\ApplicationService;
use Modules\Patent\Services\PatentNotificationService;
use Modules\Patent\Tests\Concerns\RollsBackDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Patent applications (ApplicationController), after moving its queries and transactions into ApplicationService.
 * Runs inside a rolled-back transaction; notifications are mocked (their tables are MyISAM).
 *
 * pt_application_changes and pt_step_logs are MyISAM in `aipt`, so tearDown deletes the rows this test user wrote.
 * Files a test stores in public/PT_files are deleted by the test itself.
 *
 * Kept on purpose (known issue, moved as-is): P-02 — the country details page inserts reminders.
 * P-01 (store() deleted the countries of another application) is fixed; test_store_keeps_the_countries_of_other_applications.
 */
class ApplicationTest extends TestCase
{
    use RollsBackDatabase;

    private User $user;

    /** @var MockInterface&PatentNotificationService */
    private $notifications;

    protected function setUp(): void
    {
        parent::setUp();
        $this->beginRolledBackTransaction(['pt_patent_tkts', 'pt_country_details_tkts', 'pt_country_fks', 'pt_clients',
            'pt_clients_fks', 'pt_applicants', 'pt_applicants_fks', 'pt_associates', 'pt_associates_fks', 'pt_assigneds_fks',
            'pt_service_types', 'pt_service_types_fks', 'pt_methodes', 'pt_procedures', 'pt_method_deadline_fks',
            'pt_histories', 'pt_messages', 'pt_application_changes', 'pt_step_logs', 'pt_countries', 'users']);
        config(['access_control.enabled' => false]);

        $this->notifications = $this->mock(PatentNotificationService::class)->shouldIgnoreMissing();

        $this->user = $this->makeUser();
        $this->actingAs($this->user)->withSession(['patent_locale' => 'en']);
    }

    protected function tearDown(): void
    {
        $this->rollBackTransaction();
        if (isset($this->user)) {
            // The test user is a new row, so its id matches only what this test wrote (in `aipt` these tables have
            // no auto-increment id: new rows get id 0).
            DB::table('pt_application_changes')->where('changed_by', $this->user->id)->delete();
            DB::table('pt_step_logs')->where('changed_by', $this->user->id)->delete();
        }
        parent::tearDown();
    }

    public function test_list_pages_and_datatables(): void
    {
        $ref = $this->uniqueRef('APP');
        [$patentId, $countryId, , $clientName] = $this->application($ref, ['verify' => 1]);

        $this->get(route('patent.applications.index'))->assertOk()
            ->assertViewHas('clients', fn ($clients) => $clients->contains($clientName))
            ->assertViewHas('country', fn ($countries) => $countries->contains('id', $countryId));

        $this->get(route('patent.user.application'))->assertOk()
            ->assertViewHas('data', fn ($data) => $data->total() === 1 && (int) $data->items()[0]->id === $patentId);

        $json = $this->getJson(route('patent.applications.data', ['search' => ['value' => $ref], 'start' => 0, 'length' => 10, 'draw' => 3]))
            ->assertOk()->json();
        $this->assertSame(3, $json['draw']);
        $this->assertSame(1, $json['recordsTotal']);
        $this->assertSame($ref, $json['data'][0]['aipt_ref']);
        $this->assertStringContainsString('Appland', $json['data'][0]['countries']);
        $this->assertStringContainsString('fa-check-circle', $json['data'][0]['countries'], 'verified country gets the icon');

        // verify = 0 → only applications with an unverified country; ours is verified.
        $this->assertSame(0, $this->getJson(route('patent.applications.data', ['search' => ['value' => $ref], 'verify' => 0]))->json('recordsTotal'));
        $this->assertSame(1, $this->getJson(route('patent.applications.data', ['client' => $clientName, 'sort_by' => 'updated_at']))->json('recordsTotal'));

        $mine = $this->getJson(route('patent.user.application.data', ['start' => 0, 'length' => 10, 'sort_by' => 'latest_note']))->assertOk()->json();
        $this->assertSame(1, $mine['recordsTotal'], 'my applications = only the ones this user added');
        $this->assertStringContainsString('Verified', $mine['data'][0]['countries']);
    }

    public function test_store_maps_validation_route_fields(): void
    {
        $countryId = $this->makeCountry('Storeland');
        $clientId = $this->client('Store client ' . uniqid());
        $title = 'Stored ' . uniqid();

        // PCT: one of the values pt_country_details_tkts.route accepts (it stores '' for e.g. "National").
        $response = $this->post(route('patent.applications.store'), [
            'route' => 'PCT', 'application_title' => $title, 'pct_no' => 'PCT/ST/' . uniqid(), 'pct_date' => '2025-02-01',
            'clients_fk' => [$clientId], 'assigneds_fk' => [$this->user->id], 'countries_fk' => [$countryId],
        ]);

        $id = (int) DB::table('pt_patent_tkts')->where('application_title', $title)->value('id');
        $response->assertRedirect(route('patent.applications.edit', $id))->assertSessionHas('success');
        $this->assertSame($this->user->id, (int) DB::table('pt_patent_tkts')->where('id', $id)->value('added_by'));
        $this->assertTrue(DB::table('pt_clients_fks')->where('table_id', $id)->where('pt_client_id', $clientId)->exists());
        $this->assertSame('PCT', DB::table('pt_country_details_tkts')->where('table_id', $id)
            ->where('table_type', 'pt_patent_tkts')->where('country_id', $countryId)->value('route'));
        $this->assertTrue(DB::table('pt_histories')->where('table_id', $id)->where('type', 'Created')->exists());
        $this->assertTrue(DB::table('pt_application_changes')->where('application_id', $id)->exists(), 'change tracking ran');

        // "validation" route: the EP fields are stored as PCT / priority numbers.
        $epTitle = 'EP ' . uniqid();
        $this->post(route('patent.applications.store'), [
            'route' => 'validation', 'application_title' => $epTitle, 'countries_fk' => [$countryId],
            'ep_filing_number_pct_no' => 'EPF-' . uniqid(), 'ep_filing_date_pct_date' => '2025-01-10',
            'ep_publication_number_priority_no' => 'EPP-' . uniqid(), 'ep_publication_date_priority' => '2025-03-10',
        ])->assertSessionHas('success');
        $ep = DB::table('pt_patent_tkts')->where('application_title', $epTitle)->first();
        $this->assertStringStartsWith('EPF-', $ep->pct_no);
        $this->assertStringStartsWith('EPP-', $ep->priority_no);
        $this->assertSame('2025-03-10', substr($ep->priority_date, 0, 10));
    }

    public function test_store_keeps_the_countries_of_other_applications(): void
    {
        // P-01: store() used the leaked loop variable $id (here the last service type id) as an application id
        // and deleted that application's countries.
        [$victimId, $victimCountryId] = $this->application($this->uniqueRef('VICTIM'));
        DB::table('pt_service_types')->updateOrInsert(
            ['id' => $victimId],
            ['service_name' => 'P-01 service', 'table_type' => 'pt_patent_tkts', 'created_at' => now(), 'updated_at' => now()]
        );
        $newCountryId = $this->makeCountry('Newland');

        $this->post(route('patent.applications.store'), [
            'route' => 'PCT', 'application_title' => 'P-01 ' . uniqid(), 'pct_no' => 'PCT/P01/' . uniqid(),
            'pct_date' => '2025-02-01', 'countries_fk' => [$newCountryId], 'services_fk' => [$victimId],
        ])->assertSessionHas('success');

        $this->assertTrue(DB::table('pt_country_fks')->where('table_id', $victimId)->where('table_type', 'pt_patent_tkts')
            ->where('country_id', $victimCountryId)->exists(), 'victim keeps its country');
        $this->assertTrue(DB::table('pt_country_details_tkts')->where('table_id', $victimId)->where('table_type', 'pt_patent_tkts')
            ->where('country_id', $victimCountryId)->exists(), 'victim keeps its country details');
    }

    public function test_update_saves_note_and_rolls_back_on_invalid_note(): void
    {
        $ref = $this->uniqueRef('APP');
        [$patentId, $countryId] = $this->application($ref);
        $newClient = $this->client('New client ' . uniqid());
        $payload = [
            'application_status' => 'Active', 'route' => 'PCT', 'aipt_ref' => $ref, 'application_title' => 'Updated title',
            'clients_fk' => [$newClient], 'countries_fk' => [$countryId], 'assigneds_fk' => [$this->user->id],
            'patent_comment' => 'short note',
        ];

        $this->put(route('patent.applications.update', $patentId), $payload)
            ->assertRedirect(route('patent.applications.edit', $patentId))->assertSessionHas('success');
        $this->assertSame('Updated title', DB::table('pt_patent_tkts')->where('id', $patentId)->value('application_title'));
        $this->assertSame([$newClient], DB::table('pt_clients_fks')->where('table_id', $patentId)
            ->where('table_type', 'pt_patent_tkts')->pluck('pt_client_id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame('PCT', DB::table('pt_country_details_tkts')->where('table_id', $patentId)
            ->where('table_type', 'pt_patent_tkts')->where('country_id', $countryId)->value('route'));
        $note = DB::table('pt_histories')->where('table_id', $patentId)->where('table_type', 'pt_patent_tkts')->where('type', 'Notes')->first();
        $this->assertSame('short note', $note->comment);
        $this->assertSame($this->user->id, (int) $note->added_by, 'history uses the logged-in user, not an assignee');

        // The note is validated inside the transaction: a too-long comment rolls the whole update back.
        $this->put(route('patent.applications.update', $patentId), array_merge($payload, [
            'application_title' => 'Must not stay', 'patent_comment' => str_repeat('x', 60),
        ]))->assertSessionHas('error', fn ($message) => str_starts_with($message, 'Error: '));
        $this->assertSame('Updated title', DB::table('pt_patent_tkts')->where('id', $patentId)->value('application_title'));

        // With a file: stored in public/PT_files, file name kept in the history row.
        $this->put(route('patent.applications.update', $patentId), array_merge($payload, [
            'patent_comment' => 'with file', 'attach' => UploadedFile::fake()->create('evidence.pdf', 4, 'application/pdf'),
        ]))->assertSessionHas('success');
        $fileName = DB::table('pt_histories')->where('table_id', $patentId)->where('comment', 'with file')->value('file_path');
        $this->assertNotNull($fileName);
        $this->assertFileExists(public_path('PT_files/' . $fileName));
        @unlink(public_path('PT_files/' . $fileName));
    }

    public function test_country_details_update_sub_application_and_verify(): void
    {
        [$patentId, , $detailId] = $this->application($this->uniqueRef('APP'));
        $methodId = $this->makeMethod('Step ' . uniqid());
        $payload = [
            'application_status' => 'Active', 'route' => 'PCT', 'filing_no' => 'FN-1', 'methode_id' => $methodId,
            'assigneds_fk' => [$this->user->id], 'attachment' => ['poa' => 1], 'patent_comment' => 'detail note',
        ];

        $this->post(route('patent.applications.countrydetails.update', $detailId), $payload)
            ->assertRedirect(route('patent.applications.country-details.edit', $detailId))->assertSessionHas('success');
        $detail = DB::table('pt_country_details_tkts')->find($detailId);
        $this->assertSame('FN-1', $detail->filing_no);
        $this->assertSame((int) $methodId, (int) $detail->methode_id);
        $this->assertSame(1, json_decode($detail->attachment, true)['poa']);
        $this->assertTrue(DB::table('pt_step_logs')->where('country_detail_id', $detailId)->where('changed_by', $this->user->id)->exists());
        $this->assertTrue(DB::table('pt_assigneds_fks')->where('table_id', $detailId)->where('table_type', 'pt_country_details_tkts')
            ->where('user_id', $this->user->id)->exists());
        $this->assertTrue(DB::table('pt_histories')->where('table_id', $detailId)->where('table_type', 'pt_country_details_tkts')
            ->where('type', 'Notes')->where('comment', 'detail note')->exists());

        $this->post(route('patent.applications.countrydetails.update', $detailId), array_merge($payload, [
            'filing_no' => 'FN-2', 'patent_comment' => str_repeat('x', 60),
        ]))->assertSessionHas('error', fn ($message) => str_starts_with($message, 'Error: '));
        $this->assertSame('FN-1', DB::table('pt_country_details_tkts')->where('id', $detailId)->value('filing_no'), 'rolled back');

        $this->post(route('patent.applications.countrydetails.update', 999999999), $payload)->assertSessionHas('error', 'Country details not found.');

        $subCountry = $this->makeCountry('Subland');
        $this->post(route('patent.applications.country-details.create-sub', $detailId), ['country_id' => $subCountry, 'filing_no' => 'SUB-1'])
            ->assertRedirect(route('patent.applications.country-details.edit', $detailId))->assertSessionHas('success');
        $sub = DB::table('pt_country_details_tkts')->where('table_type', 'pt_country_details_tkts')->where('table_id', $detailId)->first();
        $this->assertSame('SUB-1', $sub->filing_no);
        $service = app(ApplicationService::class);
        $this->assertTrue($service->childSubApplications($detailId)->contains('sub_id', $sub->id));
        $this->assertSame($patentId, (int) $service->getRootApplicationId($sub->id));

        $this->post(route('patent.applications.verify', $detailId))->assertSessionHas('success');
        $this->assertSame([1, $this->user->id], array_map('intval', array_values((array) DB::table('pt_country_details_tkts')
            ->where('id', $detailId)->first(['verify', 'verify_by']))));
    }

    public function test_show_and_service_data_for_the_edit_pages(): void
    {
        [$patentId, $countryId, $detailId, $clientName] = $this->application($this->uniqueRef('APP'), [
            'priority_no' => 'PR-OLD', 'priority_date' => '2024-01-01',
        ]);

        $this->get(route('patent.applications.show', $patentId))->assertOk()
            ->assertViewHas('data', fn ($data) => (int) $data->id === $patentId && str_contains($data->clients, $clientName))
            ->assertViewHas('results', []);

        $service = app(ApplicationService::class);
        $this->assertSame('PR-OLD', $service->findWithOldPriority($patentId)->old_priority_no);
        $this->assertSame([$countryId], array_map('intval', $service->linkedIds('pt_country_fks', 'country_id', $patentId)));
        $this->assertCount(1, $service->countryDetails($patentId, [$countryId]));
        [$application, $parent] = $service->applicationAndParent($service->findCountryDetail($detailId));
        $this->assertSame($patentId, (int) $application->id);
        $this->assertNull($parent);
        $this->assertSame($detailId, (int) $service->findCountryDetailsWithVerifier($detailId)->id);
    }

    public function test_create_edit_and_country_details_pages(): void
    {
        if (is_array(__('Validation'))) {
            $this->markTestSkipped('Local only: these views print __(\'Validation\'), which loads lang/en/validation.php on a case-insensitive file system.');
        }
        [$patentId, $countryId, $detailId] = $this->application($this->uniqueRef('APP'));

        $this->get(route('patent.applications.create'))->assertOk()->assertViewHas('countries')->assertViewHas('users');
        $this->get(route('patent.applications.edit', $patentId))->assertOk()
            ->assertViewHas('application', fn ($application) => (int) $application->id === $patentId)
            ->assertViewHas('country_ids', fn ($ids) => in_array($countryId, array_map('intval', $ids), true));
        $this->get(route('patent.applications.country-details.edit', $detailId))->assertOk()
            ->assertViewHas('countryDetails', fn ($details) => (int) $details->id === $detailId)
            ->assertViewHas('application', fn ($application) => (int) $application->id === $patentId);
    }

    public function test_destroy_and_import(): void
    {
        [$patentId] = $this->application($this->uniqueRef('APP'));
        $this->notifications->shouldReceive('notifyAllUsers')->once();

        $this->delete(route('patent.applications.destroy', $patentId))->assertSessionHas('success');
        $this->assertNull(DB::table('pt_patent_tkts')->find($patentId));
        $this->assertFalse(DB::table('pt_country_details_tkts')->where('table_id', $patentId)->where('table_type', 'pt_patent_tkts')->exists());
        $this->delete(route('patent.applications.destroy', 999999999))->assertSessionHas('error', 'Application not found.');

        $countryId = $this->makeCountry('Importland');
        $pctNo = 'PCT/IMP/' . uniqid();
        $this->post(route('patent.import.store'), ['country_id' => $countryId, 'file' => $this->excel([['x' => 'y']])])
            ->assertSessionHas('error', fn ($message) => str_contains($message, 'Invalid Excel file format'));

        $file = $this->excel([[1 => 'PCT', 4 => 'CR-1', 5 => 'AR-1', 6 => 'Imported title', 7 => $pctNo, 10 => 'FN-IMP', 13 => 'Import client ' . uniqid()]]);
        $this->post(route('patent.import.store'), ['country_id' => $countryId, 'file' => $file])->assertSessionHas('success');
        $imported = DB::table('pt_patent_tkts')->where('pct_no', $pctNo)->first();
        $this->assertSame('Imported title', $imported->application_title);
        $this->assertTrue(DB::table('pt_country_details_tkts')->where('table_id', $imported->id)->where('country_id', $countryId)
            ->where('filing_no', 'FN-IMP')->exists());

        // Same PCT again: no second application.
        $this->post(route('patent.import.store'), ['country_id' => $countryId, 'file' => $file])->assertSessionHas('success');
        $this->assertSame(1, DB::table('pt_patent_tkts')->where('pct_no', $pctNo)->count());
    }

    /**
     * @return array{0: int, 1: int, 2: int, 3: string} patent id, country id, country detail id, client name
     */
    private function application(string $ref, array $detailAttributes = []): array
    {
        $countryId = $this->makeCountry('Appland');
        $patentId = $this->makePatent($ref, ['added_by' => $this->user->id, 'application_status' => 'Active']);
        DB::table('pt_country_fks')->insert(['table_id' => $patentId, 'table_type' => 'pt_patent_tkts', 'country_id' => $countryId]);
        $detailId = $this->makeCountryDetail($patentId, $countryId, $detailAttributes);
        $clientName = 'Client ' . $ref;
        DB::table('pt_clients_fks')->insert(['table_id' => $patentId, 'table_type' => 'pt_patent_tkts', 'pt_client_id' => $this->client($clientName)]);

        return [$patentId, $countryId, $detailId, $clientName];
    }

    private function client(string $name): int
    {
        return (int) DB::table('pt_clients')->insertGetId(['client_name' => $name, 'created_at' => now(), 'updated_at' => now()]);
    }

    /**
     * An uploaded .xlsx: a header row in the template format (H = pct no, K = filing no, Q = status) plus the given
     * rows (column index => value). A row with string keys replaces the header (to test a wrong format).
     */
    private function excel(array $rows): UploadedFile
    {
        $sheet = (new Spreadsheet())->getActiveSheet();
        $header = array_fill(0, 17, 'col');
        [$header[7], $header[10], $header[16]] = ['PCT No', 'Filing No', 'Status'];
        if (is_string(array_key_first($rows[0]))) {
            $header = array_values($rows[0]);
            $rows = [];
        }
        $sheet->fromArray($header, null, 'A1');
        foreach ($rows as $i => $row) {
            $sheet->fromArray(array_replace(array_fill(0, 17, null), $row), null, 'A' . ($i + 2));
        }
        $path = tempnam(sys_get_temp_dir(), 'pt_import_') . '.xlsx';
        (new Xlsx($sheet->getParent()))->save($path);

        return new UploadedFile($path, 'applications.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
