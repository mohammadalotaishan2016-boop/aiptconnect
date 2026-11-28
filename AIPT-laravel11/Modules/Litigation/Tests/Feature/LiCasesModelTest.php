<?php

namespace Modules\Litigation\Tests\Feature;

use Modules\Litigation\Entities\LiAssociate;
use Modules\Litigation\Entities\LiCaseNote;
use Modules\Litigation\Entities\LiCases;
use Modules\Litigation\Entities\LiClient;
use Modules\Litigation\Entities\LiCountry;
use Modules\Litigation\Entities\LiCourtHearing;
use Modules\Litigation\Entities\LiDocument;
use Modules\Litigation\Entities\LiMethode;
use Modules\Litigation\Entities\LiProcedure;
use Modules\Litigation\Tests\LitigationTestCase;

class LiCasesModelTest extends LitigationTestCase
{
    public function test_factory_creates_a_case(): void
    {
        $case = LiCases::factory()->create();

        $this->assertDatabaseHas('li_cases', ['id' => $case->id, 'aiptref' => $case->aiptref, 'status' => 'Open']);
    }

    public function test_all_case_columns_can_be_mass_assigned(): void
    {
        $user = $this->userWith();
        $country = LiCountry::factory()->create();
        $associate = LiAssociate::query()->create(['associate_name' => 'Assoc '.uniqid(), 'country_id' => $country->id]);

        $values = [
            'aiptref' => 'LIT-'.uniqid(),
            'department' => 4,
            'case_number' => 'CN-1',
            'title' => 'Mass assigned',
            'client_id' => LiClient::factory()->create()->id,
            'attorney_id' => $user->id,
            'associate_id' => $associate->id,
            'country_id' => $country->id,
            'methode_id' => LiMethode::factory()->create()->id,
            'procedure_id' => LiProcedure::factory()->create()->id,
            'case_type' => 'Civil',
            'status' => 'Pending',
            'filing_date' => '2026-01-05',
            'closing_date' => '2026-02-05',
            'next_procedure_date' => '2026-03-05 10:00:00',
            'description' => 'Details',
            'img_path' => 'case.png',
            'added_by' => $user->id,
            'transrelated' => 1,
        ];

        $case = LiCases::query()->create($values);

        $this->assertDatabaseHas('li_cases', ['id' => $case->id] + $values);
    }

    public function test_belongs_to_relationships(): void
    {
        $user = $this->userWith();
        $client = LiClient::factory()->create();
        $country = LiCountry::factory()->create();
        $methode = LiMethode::factory()->create();
        $procedure = LiProcedure::factory()->create();
        $associate = LiAssociate::query()->create(['associate_name' => 'Assoc '.uniqid(), 'country_id' => $country->id]);

        $case = LiCases::factory()->create([
            'client_id' => $client->id,
            'attorney_id' => $user->id,
            'added_by' => $user->id,
            'associate_id' => $associate->id,
            'country_id' => $country->id,
            'methode_id' => $methode->id,
            'procedure_id' => $procedure->id,
        ])->fresh();

        $this->assertTrue($case->client->is($client));
        $this->assertTrue($case->attorney->is($user));
        $this->assertTrue($case->addedBy->is($user));
        $this->assertTrue($case->associate->is($associate));
        $this->assertTrue($case->country->is($country));
        $this->assertTrue($case->methode->is($methode));
        $this->assertTrue($case->procedure->is($procedure));
    }

    public function test_has_many_relationships(): void
    {
        $case = LiCases::factory()->create();
        $other = LiCases::factory()->create();

        $note = LiCaseNote::factory()->create(['case_id' => $case->id]);
        $hearing = LiCourtHearing::factory()->create(['case_id' => $case->id]);
        $document = LiDocument::factory()->create(['case_id' => $case->id]);
        LiCaseNote::factory()->create(['case_id' => $other->id]);

        $this->assertSame([$note->id], $case->notes->pluck('id')->all());
        $this->assertSame([$hearing->id], $case->hearings->pluck('id')->all());
        $this->assertSame([$document->id], $case->documents->pluck('id')->all());
    }

    public function test_lookups_list_their_cases(): void
    {
        $client = LiClient::factory()->create();
        $country = LiCountry::factory()->create();
        $methode = LiMethode::factory()->create();
        $procedure = LiProcedure::factory()->create();
        $associate = LiAssociate::query()->create(['associate_name' => 'Assoc '.uniqid(), 'country_id' => $country->id]);

        $case = LiCases::factory()->create([
            'client_id' => $client->id,
            'country_id' => $country->id,
            'methode_id' => $methode->id,
            'procedure_id' => $procedure->id,
            'associate_id' => $associate->id,
        ]);
        LiCases::factory()->create();

        foreach ([$client, $country, $methode, $procedure, $associate] as $lookup) {
            $this->assertSame([$case->id], $lookup->cases->pluck('id')->all(), get_class($lookup));
        }
    }

    public function test_notes_hearings_and_documents_point_back_to_their_case(): void
    {
        $case = LiCases::factory()->create();

        $this->assertTrue(LiCaseNote::factory()->create(['case_id' => $case->id])->case->is($case));
        $this->assertTrue(LiCourtHearing::factory()->create(['case_id' => $case->id])->case->is($case));
        $this->assertTrue(LiDocument::factory()->create(['case_id' => $case->id])->case->is($case));
    }
}
