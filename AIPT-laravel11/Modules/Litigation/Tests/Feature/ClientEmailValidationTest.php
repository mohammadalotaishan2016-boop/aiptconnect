<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Modules\Litigation\Rules\ClientEmailAvailable;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * ClientEmailAvailable: a new client's email must not belong to another li_client (li_clients.email is unique).
 * The rule alone, then the create-trademark modal (CasesController@createTrademark) rejecting a taken email.
 * Runs inside a rolled-back transaction (every table written here is InnoDB). Never add RefreshDatabase here.
 */
class ClientEmailValidationTest extends TestCase
{
    private const AJAX = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        parent::tearDown();
    }

    // ---- the rule ----

    public function test_an_empty_or_unused_email_passes(): void
    {
        $this->assertTrue($this->passes(null, 'Any Client'));
        $this->assertTrue($this->passes($this->email(), 'Any Client'));
    }

    public function test_the_email_of_the_same_client_passes(): void
    {
        $email = $this->email();
        $this->makeLiClient('Same Client', $email);

        $this->assertTrue($this->passes($email, '  same client '));
    }

    public function test_the_email_of_another_client_fails(): void
    {
        $email = $this->email();
        $this->makeLiClient('Other Client', $email);

        $validator = Validator::make(['email' => $email], ['email' => [new ClientEmailAvailable('New Client')]]);

        $this->assertTrue($validator->fails());
        $this->assertSame(
            'This email already belongs to another client. Choose that client from the existing clients list.',
            $validator->errors()->first('email')
        );
    }

    public function test_the_email_of_a_deleted_client_fails_too(): void
    {
        // li_clients.email is unique for deleted rows as well
        $email = $this->email();
        $this->makeLiClient('Deleted Client', $email, now());

        $this->assertFalse($this->passes($email, 'New Client'));
    }

    public function test_the_client_being_edited_may_keep_its_email(): void
    {
        $email = $this->email();
        $id = $this->makeLiClient('Edited Client', $email);

        $this->assertTrue($this->passes($email, null, $id));
    }

    // ---- the create-trademark modal ----

    public function test_the_modal_rejects_a_new_client_with_the_email_of_another_client(): void
    {
        $email = $this->email();
        $this->makeLiClient('Other Client', $email);
        $newName = 'New Client ' . uniqid();

        $this->actingAs($this->makeUser())
            ->post('/litigation/cases/create-trademark', [
                'trademark_aiptref' => 'TM-' . uniqid(), 'trademark_name' => 'Mark',
                'trademark_logo' => UploadedFile::fake()->image('logo.png'), 'case_aiptref' => 'LI-' . uniqid(),
                'create_new_client' => '1', 'new_client_name' => $newName, 'new_client_email' => $email,
            ], self::AJAX)
            ->assertStatus(422)
            ->assertJsonValidationErrors('new_client_email');

        $this->assertDatabaseMissing('li_clients', ['client_name' => $newName]);
        $this->assertDatabaseMissing('clients', ['client_name' => $newName]);
    }

    // ---- helpers ----

    private function passes(?string $email, ?string $name, ?int $ignoreId = null): bool
    {
        return Validator::make(['email' => $email], ['email' => [new ClientEmailAvailable($name, $ignoreId)]])->passes();
    }

    private function makeLiClient(string $name, string $email, $deletedAt = null): int
    {
        return (int) DB::table('li_clients')->insertGetId([
            'client_name' => $name, 'email' => $email, 'deleted_at' => $deletedAt,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function makeUser(): User
    {
        $key = str_replace('.', '', uniqid('', true));
        $user = User::find(DB::table('users')->insertGetId([
            'name' => 'Litigation Tester', 'username' => 'li_' . $key, 'gender' => 'male',
            'email' => 'li_' . $key . '@example.test', 'password' => bcrypt('secret'),
            'role_id' => 13, 'department_id' => 8, 'status' => 1, 'login_status' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]));
        $user->givePermissionTo(Permission::findOrCreate('litigation-cases-create', 'web'));

        return $user;
    }

    private function email(): string
    {
        return 'rule_' . uniqid() . '@example.test';
    }
}
