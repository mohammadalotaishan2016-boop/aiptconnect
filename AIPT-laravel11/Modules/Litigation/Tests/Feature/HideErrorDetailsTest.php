<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Errors are not shown to users: a failing query gives a fixed message with a reference
 * ("... (ref: ABCD1234)."), and the exception message is written to the log under the same reference.
 * The database error is forced with DB::beforeExecuting(), which throws a fake SQLSTATE message before the query runs.
 * Runs inside a rolled-back transaction (every table written here is InnoDB). Never add RefreshDatabase here.
 */
class HideErrorDetailsTest extends TestCase
{
    /** what the fake database error says; none of it may reach the user */
    private const SECRET = 'SQLSTATE[42S02]: Base table not found: 1146 Table aipt.secret_table in /var/www/html/secret.php';

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Log::spy();
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        parent::tearDown();
    }

    public function test_teamwatch_api_errors_show_a_fixed_message(): void
    {
        Sanctum::actingAs($this->makeUser([], 7), ['*']);
        $this->failQueriesOn(['trade_mark_tickets', 'li_cases']);

        foreach ([
            'trademarks/search',
            'trademarks/1',
            'cases/1/trademarks',
            'trademarks/summary',
            'cases/with-trademarks',
        ] as $endpoint) {
            $response = $this->getJson('/api/litigation/teamwatch/' . $endpoint);

            $response->assertStatus(500)->assertJson(['success' => false]);
            $this->assertSame(['success', 'message'], array_keys($response->json()), "$endpoint: response shape changed");
            $this->assertHidesDetails($response->json('message'), $endpoint);
        }
    }

    public function test_case_store_error_shows_a_fixed_message(): void
    {
        $this->actingAs($this->makeUser(['litigation-cases-create']));
        $this->failQueriesOn(['insert into `li_cases`']);

        $this->post('/litigation/cases/store', ['aiptref' => 'LI-' . uniqid(), 'type' => 2])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertHidesDetails(session('error'), 'case store');
    }

    public function test_case_store_trademark_validation_error_shows_the_fixed_message(): void
    {
        $this->actingAs($this->makeUser(['litigation-cases-create']));

        $this->post('/litigation/cases/store', [
            'aiptref' => 'LI-' . uniqid(), 'type' => 2,
            'is_outside_trademark_case' => '1', 'has_trademark_data' => '1', 'trademark_name' => 'Mark',
        ])->assertRedirect()->assertSessionHas('error');

        // the trademark validation message is not shown either: only the fixed message, the reason is in the log
        $message = session('error');
        $this->assertStringNotContainsString('Trademark AIPTREF is required', $message);
        $this->assertMatchesRegularExpression('/^The case was not saved .*\(ref: [A-Z0-9]{8}\)\.$/', $message);

        preg_match('/\(ref: ([A-Z0-9]{8})\)/', $message, $match);
        Log::shouldHaveReceived('error')->withArgs(
            fn ($text, $context = []) => ($context['ref'] ?? null) === $match[1]
                && str_contains($context['error'] ?? '', 'Trademark AIPTREF is required')
                && preg_match('/\.php:\d+$/', $context['file'] ?? '')
        );
    }

    public function test_create_trademark_error_shows_a_fixed_message(): void
    {
        $this->actingAs($this->makeUser(['litigation-cases-create']));
        $this->failQueriesOn(['insert into `trade_mark_tickets`']);

        $response = $this->postJson('/litigation/cases/create-trademark', [
            'trademark_aiptref' => 'TM-' . uniqid(), 'trademark_name' => 'Mark',
            'trademark_logo' => UploadedFile::fake()->image('logo.png'), 'case_aiptref' => 'LI-' . uniqid(),
            'create_new_client' => '1', 'new_client_name' => 'Client ' . uniqid(),
        ]);

        $response->assertStatus(500);
        $this->assertSame(['success', 'message'], array_keys($response->json()));
        $this->assertHidesDetails($response->json('message'), 'create trademark');
    }

    public function test_sync_opponent_error_shows_a_fixed_message(): void
    {
        $this->actingAs($this->makeUser(['litigation-cases-edit']));
        $this->failQueriesOn(['li_opponent_trademarks']);

        $response = $this->post('/litigation/cases/sync-opponent-trademark/1/1');

        $response->assertJson(['success' => false]);
        $this->assertHidesDetails($response->json('message'), 'sync opponent');
    }

    public function test_tutorial_test_page_is_hidden_outside_local(): void
    {
        $this->actingAs($this->makeUser(['litigation-tutorial-test']));
        $this->app['env'] = 'production';

        $this->get('/litigation/tutorial/test')->assertNotFound();
    }

    // ---- helpers ----

    /** Every query that contains one of $needles throws the fake database error. */
    private function failQueriesOn(array $needles): void
    {
        DB::connection()->beforeExecuting(function (string $query) use ($needles) {
            foreach ($needles as $needle) {
                if (str_contains($query, $needle)) {
                    throw new \RuntimeException(self::SECRET);
                }
            }
        });
    }

    /** The user message has a reference and no detail; the log has the detail, the reference and the file:line. */
    private function assertHidesDetails(?string $message, string $where): void
    {
        $this->assertNotNull($message, "$where: no message");
        $this->assertStringNotContainsString('SQLSTATE', $message, "$where: SQL error shown to the user");
        $this->assertStringNotContainsString('secret', $message, "$where: details shown to the user");
        $this->assertMatchesRegularExpression('/\(ref: [A-Z0-9]{8}\)\.$/', $message, "$where: no reference");

        preg_match('/\(ref: ([A-Z0-9]{8})\)/', $message, $match);
        Log::shouldHaveReceived('error')->withArgs(
            fn ($text, $context = []) => ($context['ref'] ?? null) === $match[1]
                && str_contains($context['error'] ?? '', 'secret_table')
                && preg_match('/\.php:\d+$/', $context['file'] ?? '')
        );
    }

    private function makeUser(array $permissions, int $department = 8): User
    {
        $key = str_replace('.', '', uniqid('', true));
        $user = User::find(DB::table('users')->insertGetId([
            'name' => 'Litigation Tester', 'username' => 'li_' . $key, 'gender' => 'male',
            'email' => 'li_' . $key . '@example.test', 'password' => bcrypt('secret'),
            'role_id' => 13, 'department_id' => $department, 'status' => 1, 'login_status' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]));
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        return $user;
    }
}
