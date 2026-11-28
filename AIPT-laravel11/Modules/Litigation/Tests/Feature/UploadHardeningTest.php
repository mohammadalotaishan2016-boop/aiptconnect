<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
use ZipArchive;

/**
 * Upload middlewares (app/Http/Middleware/UploadTypeGuard + ImageUploads / DocumentUploads), put on the Litigation
 * upload routes with the names of their file fields:
 *  - image.uploads:<fields>     jpg, jpeg, png, gif, webp
 *  - document.uploads:<fields>  pdf, doc, docx, xls, xlsx, csv
 * The file name must be in the list and match the real type read from the content, so SVG, PHP, HTML, an image named
 * .php, a PHP file renamed .png, a PDF as a logo or an image as a document are rejected.
 *
 * Every file is built in a temporary folder that is deleted afterwards. Rejected requests stop in the middleware, so
 * no controller writes anything. Runs inside a rolled-back transaction. Never add RefreshDatabase here.
 */
class UploadHardeningTest extends TestCase
{
    private const IMAGE_ERROR = 'must be an image (jpg, jpeg, png, gif, webp).';

    private const DOCUMENT_ERROR = 'must be a document (pdf, doc, docx, xls, xlsx, csv).';

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['access_control.enabled' => false]);

        $this->dir = sys_get_temp_dir() . '/upload-hardening-' . uniqid();
        File::makeDirectory($this->dir);

        // routes with nothing but the middlewares, to check the file types without any side effect
        $ok = fn () => response('passed');
        Route::post('/_test/image-uploads', $ok)->middleware(['web', 'image.uploads:file,files']);
        Route::post('/_test/document-uploads', $ok)->middleware(['web', 'document.uploads:file,files']);
        Route::post('/_test/logo-and-document', $ok)->middleware(['web', 'image.uploads:logo', 'document.uploads:document']);

        $this->actingAs($this->makeUser());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        parent::tearDown();
    }

    public function test_upload_routes_carry_their_middleware(): void
    {
        $expected = [
            'litigation.cases.store' => ['image.uploads:trademark_logo,trademark_new_opponent_logo'],
            'litigation.cases.create-trademark' => ['image.uploads:trademark_logo,new_opponent_logo,new_client_logo'],
            'litigation.cases.update' => ['image.uploads:img_path'],
            'litigation.documents.store' => ['document.uploads:attach'],
            'litigation.opponent-trademarks.store' => ['image.uploads:logo', 'document.uploads:document'],
            'litigation.opponent-trademarks.update' => ['image.uploads:logo', 'document.uploads:document'],
            'litigation.opponent-trademarks.histories.store' => ['document.uploads:attachment'],
        ];

        foreach ($expected as $name => $middleware) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "route $name");
            foreach ($middleware as $one) {
                $this->assertContains($one, $route->gatherMiddleware(), "$name has no $one");
            }
        }

        // the removed alias is used nowhere
        foreach (Route::getRoutes() as $route) {
            $this->assertNotContains('safe.uploads', $route->gatherMiddleware(), $route->uri());
        }
    }

    public function test_images_pass_the_image_middleware(): void
    {
        foreach ([
            $this->upload($this->png(), 'logo.png'),
            $this->upload($this->jpg(), 'logo.jpg'),
            $this->upload($this->jpg(), 'logo.jpeg'),
        ] as $file) {
            $this->post('/_test/image-uploads', ['file' => $file])->assertOk()->assertSee('passed');
        }
    }

    public function test_documents_pass_the_document_middleware(): void
    {
        foreach ([
            $this->upload($this->pdf(), 'contract.pdf'),
            $this->upload($this->docx(), 'memo.docx'),
            $this->upload(base_path('public/real_sample_products.xlsx'), 'sheet.xlsx'),
            $this->upload(base_path('public/sample_attendance_template.csv'), 'list.csv'),
            $this->upload($this->write('a.csv', "name,qty\nPen,2\n"), 'small.csv'),   // read as text
        ] as $file) {
            $this->post('/_test/document-uploads', ['file' => $file])->assertOk()->assertSee('passed');
        }
    }

    public function test_a_pdf_is_not_an_image_and_an_image_is_not_a_document(): void
    {
        $this->from('/litigation')->post('/_test/image-uploads', ['file' => $this->upload($this->pdf(), 'logo.pdf')])
            ->assertRedirect('/litigation')
            ->assertSessionHasErrors(['file' => 'The file ' . self::IMAGE_ERROR]);

        $this->from('/litigation')->post('/_test/document-uploads', ['file' => $this->upload($this->png(), 'scan.png')])
            ->assertRedirect('/litigation')
            ->assertSessionHasErrors(['file' => 'The file ' . self::DOCUMENT_ERROR]);
    }

    public function test_dangerous_files_are_rejected_by_both_middlewares(): void
    {
        $svg = $this->write('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $php = $this->write('a.php', '<?php echo 1; ?>');
        $html = $this->write('a.html', '<html><body><script>alert(1)</script></body></html>');

        $files = [
            'svg' => [$svg, 'logo.svg'],
            'PHP renamed .png' => [$php, 'logo.png'],
            'PHP renamed .pdf' => [$php, 'doc.pdf'],
            'PHP' => [$php, 'shell.php'],
            'image named .php' => [$this->png(), 'shell.php'],
            'image named .html' => [$this->png(), 'logo.html'],
            'HTML' => [$html, 'page.html'],
            'HTML renamed .pdf' => [$html, 'page.pdf'],
            'text file' => [$this->write('a.txt', 'hello'), 'notes.txt'],
        ];

        foreach (['/_test/image-uploads', '/_test/document-uploads'] as $url) {
            foreach ($files as [$path, $name]) {
                $this->from('/litigation')->post($url, ['file' => $this->upload($path, $name)])
                    ->assertRedirect('/litigation')
                    ->assertSessionHasErrors(['file']);
            }
        }
    }

    public function test_a_logo_and_a_document_in_the_same_request(): void
    {
        // the opponent trademark form sends both: each field is checked against its own list
        $this->post('/_test/logo-and-document', [
            'logo' => $this->upload($this->png(), 'logo.png'),
            'document' => $this->upload($this->pdf(), 'contract.pdf'),
        ])->assertOk()->assertSee('passed');

        $this->from('/litigation')->post('/_test/logo-and-document', [
            'logo' => $this->upload($this->pdf(), 'logo.pdf'),
            'document' => $this->upload($this->pdf(), 'contract.pdf'),
        ])->assertSessionHasErrors(['logo' => 'The logo ' . self::IMAGE_ERROR]);

        $this->from('/litigation')->post('/_test/logo-and-document', [
            'logo' => $this->upload($this->png(), 'logo.png'),
            'document' => $this->upload($this->png(), 'scan.png'),
        ])->assertSessionHasErrors(['document' => 'The document ' . self::DOCUMENT_ERROR]);
    }

    public function test_one_bad_file_in_a_list_rejects_the_request_and_json_gets_422(): void
    {
        $this->from('/litigation')->post('/_test/image-uploads', ['files' => [
            $this->upload($this->png(), 'ok.png'),
            $this->upload($this->write('b.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'), 'bad.svg'),
        ]])->assertSessionHasErrors(['files']);

        $this->postJson('/_test/image-uploads', ['file' => $this->upload($this->png(), 'shell.php')])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file']);
    }

    public function test_litigation_upload_routes_reject_wrong_files(): void
    {
        // the middlewares answer before the controller: nothing is saved
        $caseId = (int) DB::table('li_cases')->insertGetId([
            'aiptref' => 'LI-' . uniqid(), 'title' => 'Case ' . uniqid(), 'department' => 1,
            'img_path' => 'old.png', 'next_procedure_date' => '2020-02-01 09:00:00', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $svg = $this->write('c.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $php = $this->write('c.php', '<?php echo 1; ?>');
        $opponents = DB::table('li_opponent_trademarks')->count();

        $requests = [
            ['PUT', "/litigation/cases/update/$caseId", 'img_path', $this->upload($svg, 'case.svg')],
            ['PUT', "/litigation/cases/update/$caseId", 'img_path', $this->upload($this->pdf(), 'case.pdf')],
            ['POST', '/litigation/cases/store', 'trademark_new_opponent_logo', $this->upload($this->pdf(), 'opponent.pdf')],
            ['POST', '/litigation/cases/create-trademark', 'new_client_logo', $this->upload($php, 'client.png')],
            ['POST', '/litigation/cases/create-trademark', 'trademark_logo', $this->upload($this->pdf(), 'tm.pdf')],
            ['POST', '/litigation/opponent-trademarks/store', 'logo', $this->upload($svg, 'opponent.svg')],
            ['POST', '/litigation/opponent-trademarks/store', 'document', $this->upload($this->png(), 'scan.png')],
            ['PUT', '/litigation/opponent-trademarks/1', 'document', $this->upload($php, 'doc.pdf')],
            ['POST', '/litigation/opponent-trademarks/1/histories', 'attachment', $this->upload($php, 'shell.php')],
            ['POST', '/litigation/documents/store', 'attach', $this->upload($svg, 'doc.svg')],
        ];

        foreach ($requests as [$method, $url, $field, $file]) {
            $this->from('/litigation')->call($method, $url, [], [], [$field => $file])
                ->assertRedirect('/litigation')
                ->assertSessionHasErrors([$field]);
        }

        $this->assertSame('old.png', DB::table('li_cases')->where('id', $caseId)->value('img_path'));
        $this->assertSame($opponents, DB::table('li_opponent_trademarks')->count());
    }

    private function upload(string $path, string $clientName): UploadedFile
    {
        // test mode: the file is "uploaded" from its real path, with the name the browser would send
        return new UploadedFile($path, $clientName, null, null, true);
    }

    private function write(string $name, string $content): string
    {
        file_put_contents($path = $this->dir . '/' . uniqid() . '-' . $name, $content);

        return $path;
    }

    private function png(): string
    {
        $image = imagecreatetruecolor(10, 10);
        imagepng($image, $path = $this->dir . '/' . uniqid() . '.png');

        return $path;
    }

    private function jpg(): string
    {
        $image = imagecreatetruecolor(10, 10);
        imagejpeg($image, $path = $this->dir . '/' . uniqid() . '.jpg');

        return $path;
    }

    private function pdf(): string
    {
        return $this->write('a.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n");
    }

    /** A minimal Word document (the parts the type detection reads). */
    private function docx(): string
    {
        $zip = new ZipArchive();
        $zip->open($path = $this->dir . '/' . uniqid() . '.docx', ZipArchive::CREATE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"/>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body/></w:document>');
        $zip->close();

        return $path;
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
}
