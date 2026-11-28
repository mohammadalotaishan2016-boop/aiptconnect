<?php

namespace Modules\Litigation\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Modules\Litigation\Entities\LiCases;
use Modules\Litigation\Entities\LiDocument;
use Modules\Litigation\Tests\LitigationTestCase;

class DocumentsTest extends LitigationTestCase
{
    public function test_index_lists_only_active_documents(): void
    {
        $case = LiCases::factory()->create();
        LiDocument::factory()->create(['case_id' => $case->id, 'document_name' => 'power of attorney']);
        LiDocument::factory()->deleted()->create(['case_id' => $case->id, 'document_name' => 'old draft']);

        $this->actingAs($this->userWith('litigation-documents-list'))
            ->get(route('litigation.documents.index', $case->id))
            ->assertOk()
            ->assertSee('power of attorney')
            ->assertDontSee('old draft');
    }

    public function test_index_needs_permission(): void
    {
        $case = LiCases::factory()->create();

        $this->actingAs($this->userWith())
            ->get(route('litigation.documents.index', $case->id))
            ->assertForbidden();
    }

    public function test_store_uploads_the_file_and_saves_the_document(): void
    {
        $case = LiCases::factory()->create();
        $user = $this->userWith('litigation-documents-create');

        $this->actingAs($user)
            ->post(route('litigation.documents.store'), [
                'id' => $case->id,
                'comment' => 'signed contract',
                'attach' => UploadedFile::fake()->create('contract.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('litigation.documents.index', ['id' => $case->id]));

        $document = LiDocument::where('case_id', $case->id)->firstOrFail();
        $this->assertSame('signed contract', $document->document_name);
        $this->assertSame($user->id, (int) $document->added_by);
        $this->assertFileExists(public_path('Public/Li_files/' . $document->file_path));
    }

    public function test_store_rejects_disallowed_file_types(): void
    {
        $case = LiCases::factory()->create();

        $this->actingAs($this->userWith('litigation-documents-create'))
            ->post(route('litigation.documents.store'), [
                'id' => $case->id,
                'comment' => 'script',
                'attach' => UploadedFile::fake()->create('evil.php', 1, 'application/x-php'),
            ])
            ->assertSessionHasErrors('attach');

        $this->assertDatabaseMissing('li_documents', ['case_id' => $case->id]);
    }

    public function test_store_without_attachment_is_rejected(): void
    {
        $case = LiCases::factory()->create();

        $this->actingAs($this->userWith('litigation-documents-create'))
            ->post(route('litigation.documents.store'), ['id' => $case->id, 'comment' => 'no file'])
            ->assertSessionHasErrors('attach');

        $this->assertDatabaseMissing('li_documents', ['case_id' => $case->id]);
    }

    public function test_store_needs_permission(): void
    {
        $case = LiCases::factory()->create();

        $this->actingAs($this->userWith('litigation-documents-list'))
            ->post(route('litigation.documents.store'), [
                'id' => $case->id,
                'comment' => 'x',
                'attach' => UploadedFile::fake()->create('a.pdf', 1, 'application/pdf'),
            ])
            ->assertForbidden();
    }

    public function test_delete_soft_deletes_and_records_who(): void
    {
        $document = LiDocument::factory()->create();
        $user = $this->userWith('litigation-documents-delete');

        $this->actingAs($user)
            ->delete(route('litigation.documents.delete', $document->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSoftDeleted('li_documents', ['id' => $document->id, 'deleted_by' => $user->id]);
    }

    public function test_delete_needs_permission(): void
    {
        $document = LiDocument::factory()->create();

        $this->actingAs($this->userWith('litigation-documents-edit'))
            ->delete(route('litigation.documents.delete', $document->id))
            ->assertForbidden();

        $this->assertDatabaseHas('li_documents', ['id' => $document->id, 'deleted_at' => null]);
    }

    public function test_restore_brings_a_document_back(): void
    {
        $document = LiDocument::factory()->deleted()->create();

        $this->actingAs($this->userWith('litigation-documents-restore'))
            ->post(route('litigation.documents.restore', $document->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('li_documents', ['id' => $document->id, 'deleted_at' => null, 'deleted_by' => null]);
    }

    public function test_restore_needs_permission(): void
    {
        $document = LiDocument::factory()->deleted()->create();

        $this->actingAs($this->userWith('litigation-documents-delete', 'litigation-documents-deleted-list'))
            ->post(route('litigation.documents.restore', $document->id))
            ->assertForbidden();

        $this->assertSoftDeleted('li_documents', ['id' => $document->id]);
    }

    public function test_deleted_list_and_buttons_follow_permissions(): void
    {
        $case = LiCases::factory()->create();
        LiDocument::factory()->deleted()->create(['case_id' => $case->id, 'document_name' => 'in the bin']);
        $url = route('litigation.documents.index', $case->id);

        $this->actingAs($this->userWith('litigation-documents-list'))->get($url)
            ->assertDontSee('Deleted Documents')->assertDontSee('in the bin');

        $this->actingAs($this->userWith('litigation-documents-list', 'litigation-documents-deleted-list'))->get($url)
            ->assertSee('Deleted Documents')->assertSee('in the bin')->assertDontSee('/documents/restore/', false);

        $this->actingAs($this->userWith('litigation-documents-list', 'litigation-documents-deleted-list', 'litigation-documents-restore'))->get($url)
            ->assertSee('/documents/restore/', false);
    }

    public function test_download_returns_the_file(): void
    {
        File::ensureDirectoryExists(public_path('Public/Li_files'));
        File::put(public_path('Public/Li_files/stored.pdf'), 'pdf-bytes');

        $this->actingAs($this->userWith('litigation-documents-download'))
            ->get(route('litigation.documents.download', 'stored.pdf'))
            ->assertOk()
            ->assertDownload('stored.pdf');
    }

    public function test_download_of_a_missing_file_is_404(): void
    {
        $this->actingAs($this->userWith('litigation-documents-download'))
            ->get(route('litigation.documents.download', 'missing.pdf'))
            ->assertNotFound();
    }

    public function test_download_needs_permission(): void
    {
        $this->actingAs($this->userWith('litigation-documents-list'))
            ->get(route('litigation.documents.download', 'stored.pdf'))
            ->assertForbidden();
    }
}
