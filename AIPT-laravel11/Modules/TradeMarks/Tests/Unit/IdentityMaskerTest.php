<?php

namespace Modules\TradeMarks\Tests\Unit;

use App\Models\Applicant;
use App\Models\Associate;
use App\Models\Client;
use App\Models\TradeMarkTicket;
use App\Support\IdentityMasker;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * Exhaustive unit coverage for fail-closed identity masking used by TradeMarks.
 */
class IdentityMaskerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        IdentityMasker::resetCache();
        Auth::logout();
    }

    protected function tearDown(): void
    {
        IdentityMasker::resetCache();
        Auth::logout();
        parent::tearDown();
    }

    private function loginWith(array $permissions, int $id = 10): IdentityAuthStub
    {
        IdentityMasker::resetCache();
        $user = new IdentityAuthStub($id, $permissions);
        $this->actingAs($user);

        return $user;
    }

    private function loginSeeingAll(): IdentityAuthStub
    {
        return $this->loginWith([
            IdentityMasker::PERMISSION_APPLICANT,
            IdentityMasker::PERMISSION_ASSOCIATE,
            IdentityMasker::PERMISSION_CLIENT,
        ]);
    }

    /** @test */
    public function guest_cannot_see_any_identity_type()
    {
        $this->assertFalse(IdentityMasker::canSee(IdentityMasker::TYPE_APPLICANT));
        $this->assertFalse(IdentityMasker::canSee(IdentityMasker::TYPE_ASSOCIATE));
        $this->assertFalse(IdentityMasker::canSee(IdentityMasker::TYPE_CLIENT));
        $this->assertFalse(can_see_applicant_names());
        $this->assertFalse(can_see_associate_names());
        $this->assertFalse(can_see_client_names());
    }

    /** @test */
    public function unknown_type_is_always_denied()
    {
        $this->loginSeeingAll();

        $this->assertFalse(IdentityMasker::canSee('user'));
        $this->assertFalse(IdentityMasker::canSee(''));
        $this->assertNull(IdentityMasker::permissionFor('trademark'));
    }

    /** @test */
    public function permissions_are_independent_per_type()
    {
        $this->loginWith([IdentityMasker::PERMISSION_CLIENT]);

        $this->assertTrue(IdentityMasker::canSee(IdentityMasker::TYPE_CLIENT));
        $this->assertFalse(IdentityMasker::canSee(IdentityMasker::TYPE_APPLICANT));
        $this->assertFalse(IdentityMasker::canSee(IdentityMasker::TYPE_ASSOCIATE));
    }

    /** @test */
    public function can_see_uses_explicit_user_over_auth()
    {
        $this->loginWith([]);
        $allowed = new IdentityAuthStub(99, [IdentityMasker::PERMISSION_APPLICANT]);

        $this->assertFalse(IdentityMasker::canSee(IdentityMasker::TYPE_APPLICANT));
        $this->assertTrue(IdentityMasker::canSee(IdentityMasker::TYPE_APPLICANT, $allowed));
    }

    /** @test */
    public function can_see_result_is_cached_until_reset()
    {
        $user = $this->loginWith([]);

        $this->assertFalse(IdentityMasker::canSee(IdentityMasker::TYPE_CLIENT));

        $user->permissions = [IdentityMasker::PERMISSION_CLIENT];
        $this->assertFalse(IdentityMasker::canSee(IdentityMasker::TYPE_CLIENT));

        IdentityMasker::resetCache();
        $this->assertTrue(IdentityMasker::canSee(IdentityMasker::TYPE_CLIENT));
    }

    /**
     * @test
     * @dataProvider typeMapProvider
     */
    public function type_maps_to_permission_and_prefix(string $type, string $permission, string $prefix)
    {
        $this->assertSame($permission, IdentityMasker::permissionFor($type));
        $this->assertSame($prefix, IdentityMasker::prefixFor($type));
    }

    public function typeMapProvider(): array
    {
        return [
            'applicant' => [IdentityMasker::TYPE_APPLICANT, IdentityMasker::PERMISSION_APPLICANT, 'APP'],
            'associate' => [IdentityMasker::TYPE_ASSOCIATE, IdentityMasker::PERMISSION_ASSOCIATE, 'ASC'],
            'client' => [IdentityMasker::TYPE_CLIENT, IdentityMasker::PERMISSION_CLIENT, 'CLT'],
        ];
    }

    /** @test */
    public function unknown_type_uses_id_prefix()
    {
        $this->assertSame('ID', IdentityMasker::prefixFor('unknown'));
        $this->assertSame('ID-RESTRICTED', IdentityMasker::fallbackCode('unknown'));
        $this->assertSame('ID-000007', IdentityMasker::fallbackCode('unknown', 7));
    }

    /**
     * @test
     * @dataProvider fallbackCodeProvider
     */
    public function fallback_code_formats_id_or_restricted(string $type, $id, string $expected)
    {
        $this->assertSame($expected, IdentityMasker::fallbackCode($type, $id));
    }

    public function fallbackCodeProvider(): array
    {
        return [
            'client id' => [IdentityMasker::TYPE_CLIENT, 12, 'CLT-000012'],
            'applicant id zero' => [IdentityMasker::TYPE_APPLICANT, 0, 'APP-000000'],
            'associate null' => [IdentityMasker::TYPE_ASSOCIATE, null, 'ASC-RESTRICTED'],
            'client empty string' => [IdentityMasker::TYPE_CLIENT, '', 'CLT-RESTRICTED'],
            'numeric string' => [IdentityMasker::TYPE_APPLICANT, '42', 'APP-000042'],
        ];
    }

    /**
     * @test
     * @dataProvider labelProvider
     */
    public function label_covers_permission_name_code_and_id_combinations(
        array $permissions,
        string $type,
        $name,
        $code,
        $id,
        string $expected
    ) {
        if ($permissions === []) {
            Auth::logout();
        } else {
            $this->loginWith($permissions);
        }

        $this->assertSame($expected, IdentityMasker::label($type, $name, $code, $id));
    }

    public function labelProvider(): array
    {
        $clientPerm = [IdentityMasker::PERMISSION_CLIENT];

        return [
            'guest prefers code' => [[], IdentityMasker::TYPE_CLIENT, 'Acme Ltd', 'CLT-000001', 1, 'CLT-000001'],
            'guest empty code uses id' => [[], IdentityMasker::TYPE_CLIENT, 'Acme Ltd', null, 9, 'CLT-000009'],
            'guest empty code and id' => [[], IdentityMasker::TYPE_APPLICANT, 'Jane', '  ', null, 'APP-RESTRICTED'],
            'guest trims code' => [[], IdentityMasker::TYPE_ASSOCIATE, 'Partner', '  ASC-000003  ', 3, 'ASC-000003'],
            'allowed returns name' => [$clientPerm, IdentityMasker::TYPE_CLIENT, 'Acme Ltd', 'CLT-000001', 1, 'Acme Ltd'],
            'allowed trims name' => [$clientPerm, IdentityMasker::TYPE_CLIENT, '  Acme  ', 'CLT-000001', 1, 'Acme'],
            'allowed empty name uses code' => [$clientPerm, IdentityMasker::TYPE_CLIENT, '   ', 'CLT-000001', 1, 'CLT-000001'],
            'allowed empty name and code uses id' => [$clientPerm, IdentityMasker::TYPE_CLIENT, null, null, 8, 'CLT-000008'],
            'allowed empty everything' => [$clientPerm, IdentityMasker::TYPE_CLIENT, '', '', null, 'CLT-RESTRICTED'],
        ];
    }

    /** @test */
    public function wrappers_delegate_to_matching_type()
    {
        $this->assertSame('APP-000005', IdentityMasker::applicant('Jane', null, 5));
        $this->assertSame('ASC-000006', IdentityMasker::associate('Pat', null, 6));
        $this->assertSame('CLT-000007', IdentityMasker::client('Acme', null, 7));
        $this->assertSame('CLT-000007', identity_label(IdentityMasker::TYPE_CLIENT, 'Acme', null, 7));
    }

    /** @test */
    public function mask_leaves_scalars_and_null_unchanged()
    {
        $this->assertNull(IdentityMasker::mask(null));
        $this->assertSame(12, IdentityMasker::mask(12));
        $this->assertSame('plain', IdentityMasker::mask('plain'));
        $this->assertTrue(IdentityMasker::mask(true));
    }

    /** @test */
    public function mask_skips_framework_and_non_dto_objects()
    {
        $request = Request::create('/trademarks/home', 'GET');
        $response = new Response('ok');
        $file = UploadedFile::fake()->create('x.txt');
        $carbon = Carbon::parse('2026-01-01');
        $closure = static fn () => 'x';

        $this->assertSame($request, IdentityMasker::mask($request));
        $this->assertSame($response, IdentityMasker::mask($response));
        $this->assertSame($file, IdentityMasker::mask($file));
        $this->assertSame($carbon, IdentityMasker::mask($carbon));
        $this->assertSame($closure, IdentityMasker::mask($closure));

        $payload = ['app' => $this->app, 'errors' => $this->app['view']];
        $masked = IdentityMasker::mask($payload);
        $this->assertSame($this->app, $masked['app']);
    }

    /** @test */
    public function mask_does_not_resolve_entity_type_as_a_container_binding()
    {
        $this->expectNotToPerformAssertions();
        IdentityMasker::mask(['app' => $this->app]);
        IdentityMasker::maskObject($this->app);
    }

    /** @test */
    public function applicant_master_stdclass_is_masked_when_code_present()
    {
        $row = (object) ['id' => 4, 'name' => 'Jane Doe', 'code' => 'APP-000004'];

        IdentityMasker::mask($row);

        $this->assertSame('APP-000004', $row->name);
    }

    /** @test */
    public function stdclass_with_only_name_is_not_treated_as_applicant()
    {
        $userish = (object) ['id' => 4, 'name' => 'Assigned User'];

        IdentityMasker::mask($userish);

        $this->assertSame('Assigned User', $userish->name);
    }

    /** @test */
    public function eloquent_applicant_is_masked_even_without_code()
    {
        $applicant = new Applicant();
        $applicant->setRawAttributes(['id' => 11, 'name' => 'Jane Doe']);

        IdentityMasker::mask($applicant);

        $this->assertSame('APP-000011', $applicant->name);
        $this->assertSame('APP-000011', $applicant->displayName());
    }

    /** @test */
    public function eloquent_client_and_associate_masters_are_masked()
    {
        $client = new Client();
        $client->setRawAttributes(['id' => 2, 'client_name' => 'Acme Ltd', 'code' => 'CLT-000002']);
        $associate = new Associate();
        $associate->setRawAttributes(['id' => 3, 'associate_name' => 'Partner Co', 'code' => 'ASC-000003']);

        IdentityMasker::mask($client);
        IdentityMasker::mask($associate);

        $this->assertSame('CLT-000002', $client->client_name);
        $this->assertSame('ASC-000003', $associate->associate_name);
        $this->assertSame('CLT-000002', $client->displayName());
        $this->assertSame('ASC-000003', $associate->displayName());
    }

    /** @test */
    public function permitted_user_sees_real_master_names()
    {
        $this->loginSeeingAll();

        $client = new Client();
        $client->setRawAttributes(['id' => 2, 'client_name' => 'Acme Ltd', 'code' => 'CLT-000002']);
        $applicant = new Applicant();
        $applicant->setRawAttributes(['id' => 11, 'name' => 'Jane Doe', 'code' => 'APP-000011']);

        IdentityMasker::mask($client);
        IdentityMasker::mask($applicant);

        $this->assertSame('Acme Ltd', $client->client_name);
        $this->assertSame('Jane Doe', $applicant->name);
    }

    /** @test */
    public function ticket_assigned_user_name_is_never_masked()
    {
        $ticket = (object) [
            'id' => 50,
            'name' => 'Assigned User',
            'aiptref' => 'AIPT-50',
            'trademark_name' => 'Brand X',
            'filing_no' => 'F-1',
            'code' => 'SA',
            'client_name' => 'Secret Client',
            'client_code' => 'CLT-000020',
            'client_id' => 20,
            'applicant_name' => 'Secret Applicant',
            'applicant_code' => 'APP-000030',
            'applicant_id' => 30,
            'apname' => 'Secret Applicant',
            'associate_name' => 'Secret Associate',
            'associate_code' => 'ASC-000040',
            'associate_id' => 40,
            'applicant' => 'Secret Applicant String',
            'associate' => 'Secret Associate String',
            'client' => 'Secret Client String',
        ];

        IdentityMasker::mask($ticket);

        $this->assertSame('Assigned User', $ticket->name);
        $this->assertSame('Brand X', $ticket->trademark_name);
        $this->assertSame('CLT-000020', $ticket->client_name);
        $this->assertSame('CLT-000020', $ticket->client);
        $this->assertSame('APP-000030', $ticket->applicant_name);
        $this->assertSame('APP-000030', $ticket->apname);
        $this->assertSame('APP-000030', $ticket->applicant);
        $this->assertSame('ASC-000040', $ticket->associate_name);
        $this->assertSame('ASC-000040', $ticket->associate);
    }

    /** @test */
    public function ticket_without_identity_codes_uses_restricted_or_id_fallback()
    {
        $ticket = (object) [
            'aiptref' => 'AIPT-1',
            'trademark_name' => 'Brand',
            'client_name' => 'Secret Client',
            'associate_name' => 'Secret Associate',
            'applicant_name' => 'Secret Applicant',
        ];

        IdentityMasker::mask($ticket);

        $this->assertSame('CLT-RESTRICTED', $ticket->client_name);
        $this->assertSame('ASC-RESTRICTED', $ticket->associate_name);
        $this->assertSame('APP-RESTRICTED', $ticket->applicant_name);
    }

    /** @test */
    public function mixed_client_associate_row_does_not_use_country_code_for_associate()
    {
        $row = (object) [
            'id' => 1,
            'code' => 'SA',
            'client_name' => 'Acme Ltd',
            'client_code' => 'CLT-000001',
            'associate_name' => 'Partner Co',
        ];

        IdentityMasker::mask($row);

        $this->assertSame('CLT-000001', $row->client_name);
        $this->assertSame('ASC-RESTRICTED', $row->associate_name);
        $this->assertSame('SA', $row->code);
    }

    /** @test */
    public function associate_master_row_may_use_bare_code()
    {
        $row = (object) [
            'id' => 8,
            'code' => 'ASC-000008',
            'associate_name' => 'Partner Co',
        ];

        IdentityMasker::mask($row);

        $this->assertSame('ASC-000008', $row->associate_name);
    }

    /** @test */
    public function client_master_row_may_use_bare_code()
    {
        $row = (object) [
            'id' => 8,
            'code' => 'CLT-000008',
            'client_name' => 'Acme Ltd',
        ];

        IdentityMasker::mask($row);

        $this->assertSame('CLT-000008', $row->client_name);
    }

    /** @test */
    public function ticket_like_detection_accepts_any_ticket_marker()
    {
        foreach (['aiptref' => 'AIPT-1', 'trademark_name' => 'Brand', 'filing_no' => 'F-9'] as $field => $value) {
            $row = (object) [
                $field => $value,
                'name' => 'Assigned User',
                'code' => 'APP-000001',
                'client_name' => 'Acme',
                'client_code' => 'CLT-000001',
            ];

            IdentityMasker::mask($row);

            $this->assertSame('Assigned User', $row->name, $field . ' must not treat ticket name as applicant');
            $this->assertSame('CLT-000001', $row->client_name, $field . ' must still mask client');
        }
    }

    /**
     * @test
     * @dataProvider entityTypeProvider
     */
    public function entity_type_aliases_mask_comment_and_trademark_name(
        string $entityType,
        string $expected
    ) {
        $row = (object) [
            'entity_type' => $entityType,
            'comment' => 'Real Name',
            'trademark_name' => 'Real Name',
            'aiptref' => $expected,
            'trademark_id' => 15,
        ];

        IdentityMasker::mask($row);

        $this->assertSame($expected, $row->comment);
        $this->assertSame($expected, $row->trademark_name);
    }

    public function entityTypeProvider(): array
    {
        return [
            'client title case' => ['Client', 'CLT-000015'],
            'applicant lower' => ['applicant', 'APP-000015'],
            'associate upper' => ['ASSOCIATE', 'ASC-000015'],
        ];
    }

    /** @test */
    public function trademark_entity_type_does_not_mask_trademark_name()
    {
        $row = (object) [
            'entity_type' => 'Trademark',
            'comment' => 'Filed application',
            'trademark_name' => 'Brand X',
            'aiptref' => 'AIPT-99',
        ];

        IdentityMasker::mask($row);

        $this->assertSame('Filed application', $row->comment);
        $this->assertSame('Brand X', $row->trademark_name);
    }

    /** @test */
    public function permitted_entity_type_keeps_real_names()
    {
        $this->loginWith([IdentityMasker::PERMISSION_CLIENT]);

        $row = (object) [
            'entity_type' => 'Client',
            'comment' => 'Acme Ltd',
            'trademark_name' => 'Acme Ltd',
            'aiptref' => 'CLT-000001',
        ];

        IdentityMasker::mask($row);

        $this->assertSame('Acme Ltd', $row->comment);
        $this->assertSame('Acme Ltd', $row->trademark_name);
    }

    /** @test */
    public function mask_walks_arrays_collections_and_paginators()
    {
        $a = (object) ['client_name' => 'A', 'code' => 'CLT-000001'];
        $b = (object) ['client_name' => 'B', 'code' => 'CLT-000002'];
        $c = (object) ['client_name' => 'C', 'code' => 'CLT-000003'];

        $array = IdentityMasker::mask(['rows' => [$a]]);
        $this->assertSame('CLT-000001', $array['rows'][0]->client_name);

        $collection = IdentityMasker::mask(collect([$b]));
        $this->assertInstanceOf(Collection::class, $collection);
        $this->assertSame('CLT-000002', $collection[0]->client_name);

        $paginator = new LengthAwarePaginator([$c], 1, 15, 1);
        IdentityMasker::mask($paginator);
        $this->assertSame('CLT-000003', $paginator->items()[0]->client_name);
    }

    /** @test */
    public function mask_walks_loaded_eloquent_relations()
    {
        $client = new Client();
        $client->setRawAttributes(['id' => 1, 'client_name' => 'Acme Ltd', 'code' => 'CLT-000001']);
        $ticket = new TradeMarkTicket();
        $ticket->setRawAttributes(['id' => 9, 'aiptref' => 'AIPT-9', 'trademark_name' => 'Brand']);
        $ticket->setRelation('client', $client);

        IdentityMasker::mask($ticket);

        $this->assertSame('Brand', $ticket->trademark_name);
        $this->assertSame('CLT-000001', $ticket->client->client_name);
    }

    /** @test */
    public function mask_does_not_loop_on_circular_references()
    {
        $this->expectNotToPerformAssertions();

        $a = (object) ['client_name' => 'A', 'code' => 'CLT-000001'];
        $b = (object) ['client_name' => 'B', 'code' => 'CLT-000002'];
        $a->other = $b;
        $b->other = $a;

        IdentityMasker::mask($a);
    }

    /** @test */
    public function partial_permission_masks_only_denied_identities()
    {
        $this->loginWith([IdentityMasker::PERMISSION_CLIENT]);

        $row = (object) [
            'client_name' => 'Acme Ltd',
            'client_code' => 'CLT-000001',
            'applicant_name' => 'Jane Doe',
            'applicant_code' => 'APP-000002',
            'associate_name' => 'Partner Co',
            'associate_code' => 'ASC-000003',
        ];

        IdentityMasker::mask($row);

        $this->assertSame('Acme Ltd', $row->client_name);
        $this->assertSame('APP-000002', $row->applicant_name);
        $this->assertSame('ASC-000003', $row->associate_name);
    }

    /**
     * @test
     * @dataProvider searchSqlProvider
     */
    public function search_sql_is_code_only_without_permission(
        array $permissions,
        string $type,
        string $expectedSqlFragment,
        int $bindingCount
    ) {
        if ($permissions) {
            $this->loginWith($permissions);
        }

        $sql = 'SELECT * FROM x WHERE 1=1';
        $bindings = [];
        IdentityMasker::appendCodeOrNameSearch($sql, $bindings, 'Acme', $type, 'x.name', 'x.code');

        $this->assertStringContainsString($expectedSqlFragment, $sql);
        $this->assertCount($bindingCount, $bindings);
        $this->assertSame('%Acme%', $bindings[0]);
        $this->assertStringNotContainsString('Acme', $sql);
    }

    public function searchSqlProvider(): array
    {
        return [
            'guest client' => [
                [],
                IdentityMasker::TYPE_CLIENT,
                'x.code LIKE ?',
                1,
            ],
            'allowed client' => [
                [IdentityMasker::PERMISSION_CLIENT],
                IdentityMasker::TYPE_CLIENT,
                '(x.name LIKE ? OR x.code LIKE ?)',
                2,
            ],
            'guest applicant' => [
                [],
                IdentityMasker::TYPE_APPLICANT,
                'x.code LIKE ?',
                1,
            ],
        ];
    }

    /** @test */
    public function search_without_permission_never_binds_name_oracle()
    {
        $sql = 'SELECT * FROM applicants WHERE 1=1';
        $bindings = [];
        IdentityMasker::appendCodeOrNameSearch(
            $sql,
            $bindings,
            'Jane Doe',
            IdentityMasker::TYPE_APPLICANT,
            'applicants.name',
            'applicants.code'
        );

        $this->assertSame(['%Jane Doe%'], $bindings);
        $this->assertStringNotContainsString('applicants.name LIKE', $sql);
    }

    /** @test */
    public function helpers_follow_the_same_fail_closed_rules()
    {
        $this->assertFalse(can_see_client_names());
        $this->assertSame('CLT-000001', identity_label(IdentityMasker::TYPE_CLIENT, 'Acme', 'CLT-000001', 1));

        $this->loginWith([IdentityMasker::PERMISSION_CLIENT]);
        IdentityMasker::resetCache();

        $this->assertTrue(can_see_client_names());
        $this->assertSame('Acme', identity_label(IdentityMasker::TYPE_CLIENT, 'Acme', 'CLT-000001', 1));
    }

    /** @test */
    public function identity_code_prefixes_match_masker()
    {
        $this->assertSame('APP', (new Applicant())->identityCodePrefix());
        $this->assertSame('ASC', (new Associate())->identityCodePrefix());
        $this->assertSame('CLT', (new Client())->identityCodePrefix());
        $this->assertSame(IdentityMasker::TYPE_APPLICANT, (new Applicant())->identityType());
        $this->assertSame('name', (new Applicant())->identityNameColumn());
        $this->assertSame('associate_name', (new Associate())->identityNameColumn());
        $this->assertSame('client_name', (new Client())->identityNameColumn());
    }
}

final class IdentityAuthStub implements Authenticatable
{
    public function __construct(public int $id = 1, public array $permissions = [])
    {
    }

    public function getAuthIdentifierName()
    {
        return 'id';
    }

    public function getAuthIdentifier()
    {
        return $this->id;
    }

    public function getAuthPassword()
    {
        return '';
    }

    public function getAuthPasswordName()
    {
        return 'password';
    }

    public function getRememberToken()
    {
        return null;
    }

    public function setRememberToken($value): void
    {
    }

    public function getRememberTokenName()
    {
        return 'remember_token';
    }

    public function can($ability, $arguments = []): bool
    {
        return in_array($ability, $this->permissions, true);
    }
}
