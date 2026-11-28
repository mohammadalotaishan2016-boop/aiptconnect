<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Modules\Litigation\Tests\LitigationTestCase;

/**
 * DocumentsController@store: a case document must come with a file.
 * Without one the request is refused by validation (it used to crash on an undefined $fileName).
 * LitigationTestCase rolls the database back and sends public_path() to a temporary folder.
 */
class DocumentUploadTest extends LitigationTestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->makeUser();
        $this->user->givePermissionTo(Permission::findOrCreate('litigation-documents-create', 'web'));
        $this->actingAs($this->user);
    }

    public function test_upload_without_a_file_shows_a_validation_error(): void
    {
        $caseId = $this->makeCase();
        $addPage = route('litigation.documents.create', $caseId);

        $this->from($addPage)
            ->post(route('litigation.documents.store'), ['id' => $caseId, 'comment' => 'No file'])
            ->assertRedirect($addPage)
            ->assertSessionHasErrors('attach');

        $this->assertSame(0, DB::table('li_documents')->where('case_id', $caseId)->count());
    }

    public function test_upload_with_a_file_saves_the_document(): void
    {
        $caseId = $this->makeCase();

        $this->post(route('litigation.documents.store'), [
            'id' => $caseId, 'comment' => 'Court submission',
            'attach' => UploadedFile::fake()->create('submission.pdf', 20, 'application/pdf'),
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('litigation.documents.index', ['id' => $caseId]));

        $document = DB::table('li_documents')->where('case_id', $caseId)->first();
        $this->assertNotNull($document);
        $this->assertSame('Court submission', $document->document_name);

        $this->assertFileExists(public_path('Public/Li_files/' . $document->file_path));
    }

    // ---- helpers ----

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
}
