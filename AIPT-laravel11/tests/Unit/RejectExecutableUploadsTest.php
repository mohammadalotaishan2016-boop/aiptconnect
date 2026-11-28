<?php

namespace Tests\Unit;

use App\Http\Middleware\RejectExecutableUploads;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RejectExecutableUploadsTest extends TestCase
{
    private function statusFor(array $files): int
    {
        $request = Request::create('/upload', 'POST', [], [], $files, ['HTTP_ACCEPT' => 'application/json']);

        return (new RejectExecutableUploads())->handle($request, fn () => response('ok'))->getStatusCode();
    }

    private function file(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, "\xFF\xD8\xFF\xE0jpeg");

        return new UploadedFile($path, $name, 'image/jpeg', null, true);
    }

    public static function names(): array
    {
        return [
            ['shell.php', 422], ['SHELL.PHP', 422], ['x.php.jpg', 422], ['x.phtml', 422], ['x.phar', 422],
            ['run.sh', 422], ['page.html', 422], ['app.js', 422], ['.htaccess', 422], ['a.user.ini', 422],
            ['trailing.php.', 422], ['spaced.php ', 422],
            ['photo.jpg', 200], ['contract.pdf', 200], ['invoice-acme.com.pdf', 200], ['data.csv', 200],
            ['logo.svg', 200], ['report.final.docx', 200], ['noextension', 200],
        ];
    }

    #[DataProvider('names')]
    public function test_upload_names(string $name, int $expected): void
    {
        $this->assertSame($expected, $this->statusFor(['file' => $this->file($name)]));
    }

    public function test_nested_file_arrays_are_checked(): void
    {
        $this->assertSame(422, $this->statusFor([
            'docs' => [['file' => $this->file('ok.pdf')], ['file' => $this->file('bad.php')]],
        ]));
    }

    public function test_requests_without_files_pass(): void
    {
        $this->assertSame(200, $this->statusFor([]));
    }
}
